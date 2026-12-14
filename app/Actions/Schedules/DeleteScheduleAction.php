<?php

namespace App\Actions\Schedules;

use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Exceptions\DomainActionException;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class DeleteScheduleAction
{
    public function execute(Schedule $schedule): void
    {
        DB::transaction(static function () use ($schedule): void {
            $lockedSchedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $student = Student::query()->withTrashed()->lockForUpdate()->findOrFail($lockedSchedule->student_id);

            if ($lockedSchedule->status === ScheduleStatus::Complete) {
                $hasNewerTopUp = Payment::query()
                    ->where('student_id', $student->id)
                    ->where('status', PaymentStatus::Approved)
                    ->where('created_at', '>', $lockedSchedule->created_at)
                    ->exists();

                if ($hasNewerTopUp) {
                    throw new DomainActionException('Jadwal Selesai dari paket lama tidak dapat dihapus karena siswa sudah membeli paket baru.');
                }

                $student->update([
                    'remaining_quota' => $student->remaining_quota + 1,
                    'status' => $student->status === StudentStatus::Complete ? StudentStatus::Active : $student->status,
                ]);
            }

            $lockedSchedule->delete();
        });
    }
}
