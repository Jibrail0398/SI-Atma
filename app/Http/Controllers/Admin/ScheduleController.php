<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Schedules\CalculateCalendarAvailabilityAction;
use App\Actions\Schedules\CreateScheduleAction;
use App\Actions\Schedules\DeleteScheduleAction;
use App\Actions\Schedules\SyncScheduleStatusesAction;
use App\Actions\Schedules\UpdateScheduleAction;
use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainActionException;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\InstructorHoliday;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(
        Request $request,
        CalculateCalendarAvailabilityAction $calculateAvailability,
        SyncScheduleStatusesAction $syncStatuses,
    ): View {
        $syncStatuses->execute();

        $user = $request->user();
        $managedBranch = $user->managedBranch();

        $selectedBranchValue = (string) $request->query('branch', Branch::Wirasaba->value);
        $selectedBranch = $managedBranch ?? (Branch::tryFrom($selectedBranchValue) ?? Branch::Wirasaba);

        $anchorDate = $this->parseAnchorDate($request->query('date') ? (string) $request->query('date') : null);
        $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $dates[] = $weekStart->copy()->addDays($i);
        }

        $availability = $calculateAvailability->execute($dates, $selectedBranch);

        $weekSchedules = Schedule::query()
            ->with(['student.packet', 'instructor', 'car'])
            ->whereDate('session_date', '>=', $dates[0]->toDateString())
            ->whereDate('session_date', '<=', $dates[6]->toDateString())
            ->orderBy('session_date')
            ->orderBy('time_slot')
            ->get();

        $schedulesByDateAndSlot = [];
        $occupiedSlots = [];

        foreach ($weekSchedules as $schedule) {
            $dateStr = $schedule->session_date->toDateString();

            if ($schedule->branch === $selectedBranch) {
                $schedulesByDateAndSlot[$dateStr][$schedule->time_slot][] = $schedule;
            }

            if (in_array($schedule->status, ScheduleStatus::occupyingStatuses(), true)) {
                $slotKey = $dateStr.'|'.$schedule->time_slot;
                $occupiedSlots[$slotKey][] = [
                    'id' => $schedule->id,
                    'instructor_id' => $schedule->instructor_id,
                    'car_id' => $schedule->car_id,
                    'student_id' => $schedule->student_id,
                ];
            }
        }

        $activeStudents = Student::query()
            ->with('packet')
            ->withCount(['schedules as ongoing_schedules_count' => static function ($query): void {
                $query->whereIn('status', ScheduleStatus::activeStatuses());
            }])
            ->where('status', StudentStatus::Active)
            ->when($managedBranch !== null, static fn ($query) => $query->where('branch', $managedBranch->value))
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

        $activeStudentsData = $activeStudents->map(static function (Student $student): array {
            $freeQuota = max(0, $student->remaining_quota - (int) $student->ongoing_schedules_count);

            return [
                'id' => $student->id,
                'branch' => $student->branch->value,
                'branch_label' => $student->branch->label(),
                'label' => sprintf(
                    '%s · %s · Kuota Bebas: %d/%d (%s)',
                    $student->name,
                    $student->packet?->car_type?->label() ?? '-',
                    $freeQuota,
                    $student->remaining_quota,
                    $student->branch->label()
                ),
            ];
        })->values()->all();

        $instructorsData = $instructors->map(static fn (User $instructor): array => [
            'id' => $instructor->id,
            'name' => $instructor->name,
            'available_branches' => $instructor->teachingBranchValues(),
        ])->values()->all();

        $carsData = $cars->map(static fn (Car $car): array => [
            'id' => $car->id,
            'brand' => $car->brand,
            'license_plate' => $car->license_plate,
            'car_type' => $car->car_type->value,
            'car_type_label' => $car->car_type->label(),
        ])->values()->all();

        $loadedDates = array_map(
            static fn (Carbon $date): string => $date->toDateString(),
            $dates
        );

        $weekHolidays = InstructorHoliday::query()
            ->whereDate('holiday_date', '>=', $dates[0]->toDateString())
            ->whereDate('holiday_date', '<=', $dates[6]->toDateString())
            ->get(['instructor_id', 'holiday_date']);

        $holidayInstructorsByDate = [];
        foreach ($weekHolidays as $holiday) {
            $holidayInstructorsByDate[$holiday->holiday_date->toDateString()][] = $holiday->instructor_id;
        }

        return view('admin.schedules.index', [
            'selectedBranch' => $selectedBranch,
            'branches' => $user->accessibleBranches(),
            'anchorDate' => $anchorDate,
            'dates' => $dates,
            'prevWeekDate' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeekDate' => $weekStart->copy()->addWeek()->toDateString(),
            'availability' => $availability,
            'schedulesByDateAndSlot' => $schedulesByDateAndSlot,
            'activeStudents' => $activeStudents,
            'instructors' => $instructors,
            'cars' => $cars,
            'activeStudentsData' => $activeStudentsData,
            'instructorsData' => $instructorsData,
            'carsData' => $carsData,
            'occupiedSlots' => $occupiedSlots,
            'holidayInstructorsByDate' => $holidayInstructorsByDate,
            'loadedDates' => $loadedDates,
            'scheduleStatuses' => ScheduleStatus::cases(),
        ]);
    }

    public function availability(Request $request, SyncScheduleStatusesAction $syncStatuses): JsonResponse
    {
        $syncStatuses->execute();

        $validated = $request->validate([
            'branch' => ['required', Rule::in(Branch::values())],
            'session_date' => ['required', 'date'],
            'time_slot' => ['required', Rule::in(Schedule::TIME_SLOTS)],
            'ignore_schedule_id' => ['nullable', 'integer'],
        ]);

        $branch = Branch::from($validated['branch']);

        if (! $request->user()->canManageBranch($branch)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses jadwal cabang lain.');
        }

        $sessionDate = Carbon::parse($validated['session_date'])->toDateString();
        $timeSlot = $validated['time_slot'];
        $ignoreScheduleId = isset($validated['ignore_schedule_id']) ? (int) $validated['ignore_schedule_id'] : null;

        $activeSchedules = Schedule::query()
            ->select(['id', 'instructor_id', 'car_id', 'student_id'])
            ->whereDate('session_date', $sessionDate)
            ->where('time_slot', $timeSlot)
            ->whereIn('status', ScheduleStatus::occupyingStatuses())
            ->get();

        $occupied = $activeSchedules->map(static fn (Schedule $schedule): array => [
            'id' => $schedule->id,
            'instructor_id' => $schedule->instructor_id,
            'car_id' => $schedule->car_id,
            'student_id' => $schedule->student_id,
        ])->values()->all();

        $blockingSchedules = $ignoreScheduleId !== null
            ? $activeSchedules->where('id', '!=', $ignoreScheduleId)
            : $activeSchedules;

        $bookedInstructorIds = $blockingSchedules->pluck('instructor_id')->unique()->values()->all();
        $holidayInstructorIds = InstructorHoliday::query()
            ->whereDate('holiday_date', $sessionDate)
            ->pluck('instructor_id')
            ->unique()
            ->values()
            ->all();
        $unavailableInstructorIds = array_values(array_unique([...$bookedInstructorIds, ...$holidayInstructorIds]));
        $bookedCarIds = $blockingSchedules->pluck('car_id')->unique()->values()->all();
        $bookedStudentIds = $blockingSchedules->pluck('student_id')->unique()->values()->all();

        $availableInstructorIds = User::query()
            ->where('role', UserRole::Instructor)
            ->availableAtBranch($branch)
            ->when($unavailableInstructorIds !== [], static fn ($query) => $query->whereNotIn('id', $unavailableInstructorIds))
            ->orderBy('name')
            ->pluck('id')
            ->all();

        $availableCarIds = Car::query()
            ->when($bookedCarIds !== [], static fn ($query) => $query->whereNotIn('id', $bookedCarIds))
            ->orderBy('car_type')
            ->orderBy('brand')
            ->pluck('id')
            ->all();

        return response()->json([
            'slot_key' => $sessionDate.'|'.$timeSlot,
            'occupied' => $occupied,
            'booked_instructor_ids' => $bookedInstructorIds,
            'holiday_instructor_ids' => $holidayInstructorIds,
            'booked_car_ids' => $bookedCarIds,
            'booked_student_ids' => $bookedStudentIds,
            'available_instructor_ids' => $availableInstructorIds,
            'available_car_ids' => $availableCarIds,
        ]);
    }

    public function store(Request $request, CreateScheduleAction $createSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'session_date' => ['required', 'date'],
            'time_slot' => ['required', Rule::in(Schedule::TIME_SLOTS)],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'status' => ['nullable', Rule::in(ScheduleStatus::values())],
        ], [
            'session_date.required' => 'Tanggal sesi wajib diisi.',
            'time_slot.required' => 'Slot jam wajib dipilih.',
            'time_slot.in' => 'Slot jam harus berada di 07.00–20.00 dan bukan jam istirahat 12.00–13.00.',
            'student_id.required' => 'Siswa wajib dipilih.',
            'instructor_id.required' => 'Instruktur wajib dipilih.',
            'car_id.required' => 'Mobil wajib dipilih.',
        ]);

        $student = Student::query()->find((int) $validated['student_id']);

        if ($student !== null && ! $request->user()->canManageBranch($student->branch)) {
            abort(403, 'Anda tidak memiliki izin untuk menjadwalkan siswa dari cabang lain.');
        }

        try {
            $schedule = $createSchedule->execute($validated);
        } catch (DomainActionException $exception) {
            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.schedules.index', [
                'branch' => $schedule->branch->value,
                'date' => $validated['session_date'],
            ])
            ->with('toast_success', 'Jadwal kursus berhasil ditambahkan.');
    }

    public function update(Request $request, Schedule $schedule, UpdateScheduleAction $updateSchedule): RedirectResponse
    {
        if (! $request->user()->canManageBranch($schedule->branch)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah jadwal cabang lain.');
        }

        $validated = $request->validate([
            'session_date' => ['required', 'date'],
            'time_slot' => ['required', Rule::in(Schedule::TIME_SLOTS)],
            'instructor_id' => ['required', 'integer', 'exists:users,id'],
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'status' => ['required', Rule::in(ScheduleStatus::values())],
        ], [
            'time_slot.in' => 'Slot jam harus berada di 07.00–20.00 dan bukan jam istirahat 12.00–13.00.',
        ]);

        try {
            $updatedSchedule = $updateSchedule->execute($schedule, $validated);
        } catch (DomainActionException $exception) {
            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.schedules.index', [
                'branch' => $updatedSchedule->branch->value,
                'date' => $validated['session_date'],
            ])
            ->with('toast_success', 'Jadwal kursus berhasil diperbarui.');
    }

    public function destroy(Request $request, Schedule $schedule, DeleteScheduleAction $deleteSchedule): RedirectResponse
    {
        if (! $request->user()->canManageBranch($schedule->branch)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus jadwal cabang lain.');
        }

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
