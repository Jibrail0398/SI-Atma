<?php

namespace App\Actions\Schedules;

use App\Enums\Branch;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainActionException;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UpdateScheduleAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Schedule $schedule, array $data): Schedule
    {
        return DB::transaction(static function () use ($schedule, $data): Schedule {
            $lockedSchedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $oldStatus = $lockedSchedule->status;

            $timeSlot = (string) ($data['time_slot'] ?? $lockedSchedule->time_slot);
            if (! in_array($timeSlot, Schedule::TIME_SLOTS, true)) {
                throw new DomainActionException('Slot jam tidak valid atau berada di jam istirahat (12.00 - 13.00).');
            }

            $branch = Branch::from((string) ($data['branch'] ?? $lockedSchedule->branch->value));
            $sessionDate = (string) ($data['session_date'] ?? $lockedSchedule->session_date->toDateString());
            $newStatus = ScheduleStatus::from((string) ($data['status'] ?? $lockedSchedule->status->value));
            $instructorId = (int) ($data['instructor_id'] ?? $lockedSchedule->instructor_id);
            $carId = (int) ($data['car_id'] ?? $lockedSchedule->car_id);

            $student = Student::query()->with('packet')->withTrashed()->lockForUpdate()->findOrFail($lockedSchedule->student_id);
            $instructor = User::query()->where('role', UserRole::Instructor)->lockForUpdate()->find($instructorId);
            $car = Car::query()->lockForUpdate()->findOrFail($carId);

            if ($instructor === null) {
                throw new DomainActionException('Instruktur yang dipilih tidak valid atau sudah tidak aktif.');
            }

            if ($newStatus !== ScheduleStatus::Cancelled && ! $instructor->isAvailableAtBranch($branch)) {
                throw new DomainActionException(
                    sprintf(
                        'Instruktur %s tidak bersedia mengajar di cabang %s.',
                        $instructor->name,
                        $branch->label()
                    )
                );
            }

            if ($newStatus !== ScheduleStatus::Cancelled && $instructor->isOnHolidayOn($sessionDate)) {
                throw new DomainActionException(
                    sprintf(
                        'Instruktur %s sedang libur pada tanggal %s.',
                        $instructor->name,
                        Carbon::parse($sessionDate)->translatedFormat('d M Y')
                    )
                );
            }

            if ($car->car_type !== $student->packet->car_type) {
                throw new DomainActionException(
                    sprintf(
                        'Transmisi mobil (%s) harus sama dengan paket siswa (%s).',
                        $car->car_type->label(),
                        $student->packet->car_type->label()
                    )
                );
            }

            if ($newStatus === ScheduleStatus::Complete && ! Schedule::hasEndedAt($sessionDate, $timeSlot)) {
                throw new DomainActionException('Status sesi tidak dapat diubah ke Selesai karena jam saat ini belum melewati jam sesi.');
            }

            if ($newStatus !== ScheduleStatus::Cancelled) {
                CreateScheduleAction::assertNoGlobalConflict(
                    sessionDate: $sessionDate,
                    timeSlot: $timeSlot,
                    instructorId: $instructor->id,
                    carId: $car->id,
                    studentId: $student->id,
                    ignoreScheduleId: $lockedSchedule->id,
                );
            }

            // Transition: Complete -> Non-Complete (rollback quota +1 unless newer top-up exists)
            if ($oldStatus === ScheduleStatus::Complete && $newStatus !== ScheduleStatus::Complete) {
                $hasNewerTopUp = Payment::query()
                    ->where('student_id', $student->id)
                    ->where('status', PaymentStatus::Approved)
                    ->where('created_at', '>', $lockedSchedule->created_at)
                    ->exists();

                if ($hasNewerTopUp) {
                    throw new DomainActionException('Jadwal Selesai dari paket sebelumnya tidak dapat diubah karena siswa sudah melakukan pembelian paket baru.');
                }

                $student->update([
                    'remaining_quota' => $student->remaining_quota + 1,
                    'status' => $student->status === StudentStatus::Complete ? StudentStatus::Active : $student->status,
                ]);
            }

            // Transition: Cancelled -> Active or Complete (re-validate student status & available quota)
            if ($oldStatus === ScheduleStatus::Cancelled && $newStatus !== ScheduleStatus::Cancelled) {
                if ($student->status !== StudentStatus::Active) {
                    throw new DomainActionException('Siswa tidak berstatus Aktif sehingga jadwal yang dibatalkan tidak dapat diaktifkan kembali.');
                }

                $activeCount = Schedule::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ScheduleStatus::activeStatuses())
                    ->whereKeyNot($lockedSchedule->id)
                    ->lockForUpdate()
                    ->count();

                if (($student->remaining_quota - $activeCount) < 1) {
                    throw new DomainActionException('Kuota bebas siswa tidak mencukupi untuk mengaktifkan kembali jadwal ini.');
                }
            }

            $lockedSchedule->update([
                'branch' => $branch,
                'session_date' => $sessionDate,
                'time_slot' => $timeSlot,
                'instructor_id' => $instructor->id,
                'car_id' => $car->id,
                'night_fee' => Schedule::nightFeeForSlot($timeSlot),
                'status' => $newStatus,
            ]);

            // Transition: Non-Complete -> Complete (deduct quota -1 & auto complete student if 0)
            if ($oldStatus !== ScheduleStatus::Complete && $newStatus === ScheduleStatus::Complete) {
                $newQuota = max(0, $student->remaining_quota - 1);
                $remainingActive = Schedule::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ScheduleStatus::activeStatuses())
                    ->count();

                $student->update([
                    'remaining_quota' => $newQuota,
                    'status' => ($newQuota === 0 && $remainingActive === 0) ? StudentStatus::Complete : $student->status,
                ]);
            }

            return $lockedSchedule->fresh(['student', 'instructor', 'car']);
        });
    }
}
