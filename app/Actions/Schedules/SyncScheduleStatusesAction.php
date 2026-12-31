<?php

namespace App\Actions\Schedules;

use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Models\Schedule;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SyncScheduleStatusesAction
{
    /**
     * Automatically transition active schedules whose session window has started or ended.
     *
     * - NotStarted -> OnGoing when current time is within [start, end)
     * - NotStarted / OnGoing -> Complete when current time >= end (with student quota deduction)
     */
    public function execute(?CarbonInterface $now = null): int
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $current = $now !== null
            ? Carbon::instance($now)->setTimezone($timezone)
            : now()->setTimezone($timezone);

        $candidates = Schedule::query()
            ->whereIn('status', ScheduleStatus::activeStatuses())
            ->whereDate('session_date', '<=', $current->toDateString())
            ->get();

        $updatedCount = 0;

        foreach ($candidates as $candidate) {
            $targetStatus = Schedule::resolveStatusForTime(
                $candidate->session_date->toDateString(),
                $candidate->time_slot,
                $current,
            );

            $shouldTransition = match ($candidate->status) {
                ScheduleStatus::NotStarted => in_array($targetStatus, [ScheduleStatus::OnGoing, ScheduleStatus::Complete], true),
                ScheduleStatus::OnGoing => $targetStatus === ScheduleStatus::Complete,
                default => false,
            };

            if (! $shouldTransition) {
                continue;
            }

            $didUpdate = DB::transaction(static function () use ($candidate, $targetStatus): bool {
                $lockedSchedule = Schedule::query()->lockForUpdate()->find($candidate->id);

                if ($lockedSchedule === null || ! in_array($lockedSchedule->status, ScheduleStatus::activeStatuses(), true)) {
                    return false;
                }

                $previousStatus = $lockedSchedule->status;

                if ($previousStatus === $targetStatus) {
                    return false;
                }

                $lockedSchedule->update([
                    'status' => $targetStatus,
                ]);

                if ($previousStatus !== ScheduleStatus::Complete && $targetStatus === ScheduleStatus::Complete) {
                    $student = Student::query()
                        ->withTrashed()
                        ->lockForUpdate()
                        ->find($lockedSchedule->student_id);

                    if ($student !== null) {
                        $newQuota = max(0, $student->remaining_quota - 1);
                        $remainingActive = Schedule::query()
                            ->where('student_id', $student->id)
                            ->whereIn('status', ScheduleStatus::activeStatuses())
                            ->count();

                        $student->update([
                            'remaining_quota' => $newQuota,
                            'status' => ($newQuota === 0 && $remainingActive === 0 && $student->status === StudentStatus::Active)
                                ? StudentStatus::Complete
                                : $student->status,
                        ]);
                    }
                }

                return true;
            });

            if ($didUpdate) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }
}
