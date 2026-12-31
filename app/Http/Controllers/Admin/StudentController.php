<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $branch = (string) $request->query('branch', '');
        $status = (string) $request->query('status', '');

        $students = Student::query()
            ->with('packet')
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when(in_array($branch, Branch::values(), true), static fn ($query) => $query->where('branch', $branch))
            ->when(in_array($status, StudentStatus::values(), true), static fn ($query) => $query->where('status', $status))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'branches' => Branch::cases(),
            'statuses' => StudentStatus::cases(),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:25'],
            'address' => ['required', 'string'],
            'branch' => ['required', Rule::in(Branch::values())],
            'status' => ['required', Rule::in(StudentStatus::values())],
        ]);

        $newStatus = StudentStatus::from($validated['status']);

        if ($newStatus === StudentStatus::Expired && $student->status !== StudentStatus::Expired) {
            $hasActiveSchedules = Schedule::query()
                ->where('student_id', $student->id)
                ->whereIn('status', ScheduleStatus::activeStatuses())
                ->exists();

            if ($hasActiveSchedules) {
                return back()
                    ->withInput()
                    ->with('toast_error', 'Status tidak dapat diubah ke Kedaluwarsa karena siswa masih memiliki jadwal aktif (Belum Mulai / Sedang Berlangsung).');
            }
        }

        if ($newStatus === StudentStatus::Active && $student->status !== StudentStatus::Active && $student->remaining_quota < 1) {
            return back()
                ->withInput()
                ->with('toast_error', 'Siswa dengan sisa kuota 0 hanya dapat diaktifkan kembali melalui tambah paket di menu Pembayaran.');
        }

        $student->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'branch' => $validated['branch'],
            'status' => $newStatus,
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('toast_success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $hasActiveSchedules = Schedule::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ScheduleStatus::activeStatuses())
            ->exists();

        if ($hasActiveSchedules) {
            return back()->with('toast_error', 'Siswa tidak dapat dihapus karena masih memiliki jadwal aktif (Belum Mulai / Sedang Berlangsung).');
        }

        $student->delete();

        return redirect()
            ->route('admin.students.index')
            ->with('toast_success', 'Data siswa berhasil dihapus.');
    }
}
