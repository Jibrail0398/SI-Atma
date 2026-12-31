<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\InstructorHoliday;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstructorController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $instructors = User::query()
            ->with(['holidays' => static fn ($query) => $query->orderBy('holiday_date')])
            ->where('role', UserRole::Instructor)
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.instructors.index', [
            'instructors' => $instructors,
            'branches' => Branch::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'available_branches' => ['required', 'array', 'min:1'],
            'available_branches.*' => ['required', 'string', Rule::in(Branch::values())],
            'address' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'username.unique' => 'Username sudah terdaftar sebelumnya.',
            'available_branches.required' => 'Pilih minimal satu cabang kesediaan mengajar.',
            'available_branches.min' => 'Pilih minimal satu cabang kesediaan mengajar.',
        ]);

        $availableBranches = $this->normalizeAvailableBranches($validated['available_branches']);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('avatars', 'public')
            : null;

        User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'branch' => $this->resolveLegacyBranch($availableBranches),
            'available_branches' => $availableBranches,
            'address' => $validated['address'],
            'role' => UserRole::Instructor,
            'photo' => $photoPath,
        ]);

        return redirect()
            ->route('admin.instructors.index')
            ->with('toast_success', 'Data instruktur berhasil ditambahkan.');
    }

    public function update(Request $request, User $instructor): RedirectResponse
    {
        if ($instructor->role !== UserRole::Instructor) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($instructor->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'available_branches' => ['required', 'array', 'min:1'],
            'available_branches.*' => ['required', 'string', Rule::in(Branch::values())],
            'address' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'username.unique' => 'Username sudah terdaftar sebelumnya.',
            'available_branches.required' => 'Pilih minimal satu cabang kesediaan mengajar.',
            'available_branches.min' => 'Pilih minimal satu cabang kesediaan mengajar.',
        ]);

        $availableBranches = $this->normalizeAvailableBranches($validated['available_branches']);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'phone' => $validated['phone'] ?? null,
            'branch' => $this->resolveLegacyBranch($availableBranches),
            'available_branches' => $availableBranches,
            'address' => $validated['address'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        if ($request->hasFile('photo')) {
            if ($instructor->photo) {
                Storage::disk('public')->delete($instructor->photo);
            }
            $payload['photo'] = $request->file('photo')->store('avatars', 'public');
        }

        $instructor->update($payload);

        return redirect()
            ->route('admin.instructors.index')
            ->with('toast_success', 'Data instruktur berhasil diperbarui.');
    }

    public function destroy(User $instructor): RedirectResponse
    {
        if ($instructor->role !== UserRole::Instructor) {
            abort(404);
        }

        $hasActiveSchedules = Schedule::query()
            ->where('instructor_id', $instructor->id)
            ->whereIn('status', ScheduleStatus::activeStatuses())
            ->exists();

        if ($hasActiveSchedules) {
            return back()->with('toast_error', 'Instruktur tidak dapat dihapus karena masih memiliki jadwal aktif (Belum Mulai / Sedang Berlangsung).');
        }

        $instructor->delete();

        return redirect()
            ->route('admin.instructors.index')
            ->with('toast_success', 'Data instruktur berhasil dihapus.');
    }

    public function storeHoliday(Request $request, User $instructor): RedirectResponse
    {
        if ($instructor->role !== UserRole::Instructor) {
            abort(404);
        }

        $validated = $request->validate([
            'holiday_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'holiday_date.required' => 'Tanggal libur wajib dipilih.',
            'holiday_date.date' => 'Format tanggal libur tidak valid.',
        ]);

        $holidayDate = Carbon::parse($validated['holiday_date'])->toDateString();
        $reason = isset($validated['reason']) && trim($validated['reason']) !== ''
            ? trim($validated['reason'])
            : null;

        try {
            $errorMessage = DB::transaction(static function () use ($instructor, $holidayDate, $reason): ?string {
                $lockedInstructor = User::query()
                    ->where('role', UserRole::Instructor)
                    ->lockForUpdate()
                    ->findOrFail($instructor->id);

                $alreadyExists = $lockedInstructor->holidays()
                    ->whereDate('holiday_date', $holidayDate)
                    ->exists();

                if ($alreadyExists) {
                    return 'Tanggal libur tersebut sudah terdaftar untuk instruktur ini.';
                }

                $hasActiveSchedulesOnDate = Schedule::query()
                    ->where('instructor_id', $lockedInstructor->id)
                    ->whereDate('session_date', $holidayDate)
                    ->whereIn('status', ScheduleStatus::activeStatuses())
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveSchedulesOnDate) {
                    return 'Tidak dapat menambahkan libur karena instruktur masih memiliki jadwal aktif pada tanggal tersebut.';
                }

                $lockedInstructor->holidays()->create([
                    'holiday_date' => $holidayDate,
                    'reason' => $reason,
                ]);

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('toast_error', 'Tanggal libur tersebut sudah terdaftar untuk instruktur ini.');
        }

        if ($errorMessage !== null) {
            return back()
                ->withInput()
                ->with('toast_error', $errorMessage);
        }

        return redirect()
            ->route('admin.instructors.index')
            ->with('toast_success', 'Jadwal libur instruktur berhasil ditambahkan.');
    }

    public function destroyHoliday(User $instructor, InstructorHoliday $holiday): RedirectResponse
    {
        if ($instructor->role !== UserRole::Instructor || $holiday->instructor_id !== $instructor->id) {
            abort(404);
        }

        $holiday->delete();

        return redirect()
            ->route('admin.instructors.index')
            ->with('toast_success', 'Jadwal libur instruktur berhasil dihapus.');
    }

    /**
     * Normalize selected branches to canonical Branch enum order without duplicates.
     *
     * @param  array<int, string>  $selectedBranches
     * @return list<string>
     */
    private function normalizeAvailableBranches(array $selectedBranches): array
    {
        $normalized = [];

        foreach (Branch::cases() as $branch) {
            if (in_array($branch->value, $selectedBranches, true)) {
                $normalized[] = $branch->value;
            }
        }

        return $normalized;
    }

    /**
     * Derive a backwards-compatible single/all UserBranch enum from selected branches.
     *
     * @param  list<string>  $availableBranches
     */
    private function resolveLegacyBranch(array $availableBranches): UserBranch
    {
        if (count($availableBranches) === 1) {
            return UserBranch::from($availableBranches[0]);
        }

        return UserBranch::All;
    }
}
