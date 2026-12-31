<?php

namespace App\Actions\Schedules;

use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\ScheduleStatus;
use App\Enums\UserRole;
use App\Models\Car;
use App\Models\InstructorHoliday;
use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonInterface;

class CalculateCalendarAvailabilityAction
{
    /**
     * Compute slot capacity and daily "Jadwal Habis" indicators across the given dates.
     *
     * When a branch is specified, instructor capacity is scoped to instructors willing to teach at that branch,
     * while conflicts are still checked globally across all branches.
     *
     * @param  list<CarbonInterface>  $dates
     * @return array{
     *     total_instructors: int,
     *     total_matic_cars: int,
     *     total_manual_cars: int,
     *     days: array<string, array{
     *         is_full: bool,
     *         full_slots_count: int,
     *         slots: array<string, array{
     *             free_instructors: int,
     *             free_matic_cars: int,
     *             free_manual_cars: int,
     *             remaining_capacity: int,
     *             is_full: bool
     *         }>
     *     }>
     * }
     */
    public function execute(array $dates, ?Branch $branch = null): array
    {
        $eligibleInstructorIds = User::query()
            ->where('role', UserRole::Instructor)
            ->when($branch !== null, static fn ($query) => $query->availableAtBranch($branch))
            ->pluck('id')
            ->all();

        $eligibleInstructorLookup = array_flip($eligibleInstructorIds);
        $totalInstructors = count($eligibleInstructorIds);

        $totalMaticCars = Car::query()
            ->where('car_type', CarType::Matic)
            ->count();

        $totalManualCars = Car::query()
            ->where('car_type', CarType::Manual)
            ->count();

        $dateStrings = array_map(
            static fn (CarbonInterface $date): string => $date->toDateString(),
            $dates
        );

        $activeSchedules = $dateStrings === []
            ? collect()
            : Schedule::query()
                ->with('car')
                ->whereDate('session_date', '>=', min($dateStrings))
                ->whereDate('session_date', '<=', max($dateStrings))
                ->whereIn('status', ScheduleStatus::occupyingStatuses())
                ->get();

        $holidayInstructorsByDate = [];
        if ($dateStrings !== [] && $eligibleInstructorIds !== []) {
            $holidays = InstructorHoliday::query()
                ->whereIn('instructor_id', $eligibleInstructorIds)
                ->whereDate('holiday_date', '>=', min($dateStrings))
                ->whereDate('holiday_date', '<=', max($dateStrings))
                ->get(['instructor_id', 'holiday_date']);

            foreach ($holidays as $holiday) {
                $holidayInstructorsByDate[$holiday->holiday_date->toDateString()][$holiday->instructor_id] = true;
            }
        }

        $grouped = [];
        foreach ($activeSchedules as $schedule) {
            $dateKey = $schedule->session_date->toDateString();
            $slotKey = $schedule->time_slot;
            $grouped[$dateKey][$slotKey][] = $schedule;
        }

        $days = [];

        foreach ($dateStrings as $dateKey) {
            $slots = [];
            $fullSlotsCount = 0;

            foreach (Schedule::TIME_SLOTS as $timeSlot) {
                $slotSchedules = $grouped[$dateKey][$timeSlot] ?? [];
                $usedInstructors = $holidayInstructorsByDate[$dateKey] ?? [];
                $usedMaticCars = [];
                $usedManualCars = [];

                foreach ($slotSchedules as $schedule) {
                    if ($branch === null || isset($eligibleInstructorLookup[$schedule->instructor_id])) {
                        $usedInstructors[$schedule->instructor_id] = true;
                    }

                    if ($schedule->car?->car_type === CarType::Matic) {
                        $usedMaticCars[$schedule->car_id] = true;
                    } elseif ($schedule->car?->car_type === CarType::Manual) {
                        $usedManualCars[$schedule->car_id] = true;
                    }
                }

                $freeInstructors = max(0, $totalInstructors - count($usedInstructors));
                $freeMaticCars = max(0, $totalMaticCars - count($usedMaticCars));
                $freeManualCars = max(0, $totalManualCars - count($usedManualCars));
                $remainingCapacity = min($freeInstructors, $freeMaticCars + $freeManualCars);
                $isSlotFull = $remainingCapacity === 0;

                if ($isSlotFull) {
                    $fullSlotsCount++;
                }

                $slots[$timeSlot] = [
                    'free_instructors' => $freeInstructors,
                    'free_matic_cars' => $freeMaticCars,
                    'free_manual_cars' => $freeManualCars,
                    'remaining_capacity' => $remainingCapacity,
                    'is_full' => $isSlotFull,
                ];
            }

            $days[$dateKey] = [
                'is_full' => $fullSlotsCount === count(Schedule::TIME_SLOTS),
                'full_slots_count' => $fullSlotsCount,
                'slots' => $slots,
            ];
        }

        return [
            'total_instructors' => $totalInstructors,
            'total_matic_cars' => $totalMaticCars,
            'total_manual_cars' => $totalManualCars,
            'days' => $days,
        ];
    }
}
