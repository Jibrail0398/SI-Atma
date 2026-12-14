<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Schedules\CalculateCalendarAvailabilityAction;
use App\Actions\Schedules\CreateScheduleAction;
use App\Actions\Schedules\DeleteScheduleAction;
use App\Actions\Schedules\UpdateScheduleAction;
use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainActionException;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request, CalculateCalendarAvailabilityAction $calculateAvailability): View
    {
        $selectedBranchValue = (string) $request->query('branch', Branch::Wirasaba->value);
        $selectedBranch = Branch::tryFrom($selectedBranchValue) ?? Branch::Wirasaba;

        $anchorDate = $this->parseAnchorDate($request->query('date') ? (string) $request->query('date') : null);
        $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $dates[] = $weekStart->copy()->addDays($i);
        }

        $availability = $calculateAvailability->execute($dates);

        $schedules = Schedule::query()
            ->with(['student.packet', 'instructor', 'car'])
            ->where('branch', $selectedBranch->value)
            ->whereDate('session_date', '>=', $dates[0]->toDateString())
            ->whereDate('session_date', '<=', $dates[6]->toDateString())
            ->orderBy('session_date')
            ->orderBy('time_slot')
            ->get();

        $schedulesByDateAndSlot = [];
        foreach ($schedules as $schedule) {
            $schedulesByDateAndSlot[$schedule->session_date->toDateString()][$schedule->time_slot][] = $schedule;
        }

        $activeStudents = Student::query()
            ->with('packet')
            ->withCount(['schedules as ongoing_schedules_count' => static function ($query): void {
                $query->where('status', ScheduleStatus::OnGoing);
            }])
            ->where('status', StudentStatus::Active)
            ->orderBy('name')
            ->get();

        $instructors = User::query()
            ->where('role', UserRole::Instructor)
            ->orderBy('name')
            ->get();

        $cars = Car::query()
            ->orderBy('car_type')
            ->orderBy('brand')
            ->get();

        return view('admin.schedules.index', [
            'selectedBranch' => $selectedBranch,
            'branches' => Branch::cases(),
            'anchorDate' => $anchorDate,
            'dates' => $dates,
            'prevWeekDate' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeekDate' => $weekStart->copy()->addWeek()->toDateString(),
            'availability' => $availability,
            'schedulesByDateAndSlot' => $schedulesByDateAndSlot,
            'activeStudents' => $activeStudents,
            'instructors' => $instructors,
            'cars' => $cars,
            'scheduleStatuses' => ScheduleStatus::cases(),
        ]);
    }

    public function store(Request $request, CreateScheduleAction $createSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'branch' => ['required', Rule::in(Branch::values())],
            'session_date' => ['required', 'date'],
            'time_slot' => ['required', Rule::in(Schedule::TIME_SLOTS)],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'status' => ['nullable', Rule::in(ScheduleStatus::values())],
        ], [
            'branch.required' => 'Cabang wajib dipilih.',
            'session_date.required' => 'Tanggal sesi wajib diisi.',
            'time_slot.required' => 'Slot jam wajib dipilih.',
            'time_slot.in' => 'Slot jam harus berada di 07.00–20.00 dan bukan jam istirahat 12.00–13.00.',
            'student_id.required' => 'Siswa wajib dipilih.',
            'instructor_id.required' => 'Instruktur wajib dipilih.',
            'car_id.required' => 'Mobil wajib dipilih.',
        ]);

        try {
            $createSchedule->execute($validated);
        } catch (DomainActionException $exception) {
            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.schedules.index', [
                'branch' => $validated['branch'],
                'date' => $validated['session_date'],
            ])
            ->with('toast_success', 'Jadwal kursus berhasil ditambahkan.');
    }

    public function update(Request $request, Schedule $schedule, UpdateScheduleAction $updateSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'branch' => ['required', Rule::in(Branch::values())],
            'session_date' => ['required', 'date'],
            'time_slot' => ['required', Rule::in(Schedule::TIME_SLOTS)],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'status' => ['required', Rule::in(ScheduleStatus::values())],
        ], [
            'time_slot.in' => 'Slot jam harus berada di 07.00–20.00 dan bukan jam istirahat 12.00–13.00.',
        ]);

        try {
            $updateSchedule->execute($schedule, $validated);
        } catch (DomainActionException $exception) {
            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.schedules.index', [
                'branch' => $validated['branch'],
                'date' => $validated['session_date'],
            ])
            ->with('toast_success', 'Jadwal kursus berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule, DeleteScheduleAction $deleteSchedule): RedirectResponse
    {
        $branch = $schedule->branch->value;
        $sessionDate = $schedule->session_date->toDateString();

        try {
            $deleteSchedule->execute($schedule);
        } catch (DomainActionException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.schedules.index', [
                'branch' => $branch,
                'date' => $sessionDate,
            ])
            ->with('toast_success', 'Jadwal kursus berhasil dihapus.');
    }

    private function parseAnchorDate(?string $date): Carbon
    {
        if ($date === null || trim($date) === '') {
            return now()->startOfDay();
        }

        try {
            return Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }
}
