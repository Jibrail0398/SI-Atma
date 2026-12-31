<?php

namespace App\Actions\Schedules;

use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainActionException;
use App\Models\Car;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CreateScheduleAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Schedule
    {
        return DB::transaction(static function () use ($data): Schedule {
            $timeSlot = (string) $data['time_slot'];

            if (! in_array($timeSlot, Schedule::TIME_SLOTS, true)) {
                throw new DomainActionException('Slot jam tidak valid atau berada di jam istirahat (12.00 - 13.00).');
            }

            $branch = Branch::from((string) $data['branch']);
            $sessionDate = (string) $data['session_date'];
            $status = Schedule::resolveStatusForTime($sessionDate, $timeSlot);

            $student = Student::query()->with('packet')->lockForUpdate()->findOrFail((int) $data['student_id']);
            $instructor = User::query()->where('role', UserRole::Instructor)->lockForUpdate()->find((int) $data['instructor_id']);
            $car = Car::query()->lockForUpdate()->findOrFail((int) $data['car_id']);

            if ($instructor === null) {
                throw new DomainActionException('Instruktur yang dipilih tidak valid atau sudah tidak aktif.');
            }

            if (! $instructor->isAvailableAtBranch($branch)) {
                throw new DomainActionException(
                    sprintf(
                        'Instruktur %s tidak bersedia mengajar di cabang %s.',
                        $instructor->name,
                        $branch->label()
                    )
                );
            }

            if ($instructor->isOnHolidayOn($sessionDate)) {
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

            if ($status !== ScheduleStatus::Cancelled) {
                if ($student->status !== StudentStatus::Active) {
                    throw new DomainActionException('Siswa tidak berstatus Aktif sehingga tidak dapat dijadwalkan.');
                }

                $activeCount = Schedule::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ScheduleStatus::activeStatuses())
                    ->lockForUpdate()
                    ->count();

                if (($student->remaining_quota - $activeCount) < 1) {
                    throw new DomainActionException('Kuota bebas siswa tidak mencukupi (seluruh sisa kuota sudah terpakai jadwal aktif).');
                }

                self::assertNoGlobalConflict($sessionDate, $timeSlot, $instructor->id, $car->id, $student->id);
            }

            $schedule = Schedule::query()->create([
                'branch' => $branch,
                'session_date' => $sessionDate,
                'time_slot' => $timeSlot,
                'instructor_id' => $instructor->id,
                'student_id' => $student->id,
                'car_id' => $car->id,
                'night_fee' => Schedule::nightFeeForSlot($timeSlot),
                'status' => $status,
            ]);

            if ($status === ScheduleStatus::Complete) {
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

            return $schedule->fresh(['student', 'instructor', 'car']);
        });
    }

    public static function assertNoGlobalConflict(
        string $sessionDate,
        string $timeSlot,
        int $instructorId,
        int $carId,
        int $studentId,
        ?int $ignoreScheduleId = null,
    ): void {
        $baseQuery = Schedule::query()
            ->whereDate('session_date', $sessionDate)
            ->where('time_slot', $timeSlot)
            ->whereIn('status', ScheduleStatus::occupyingStatuses())
            ->when($ignoreScheduleId !== null, static fn ($query) => $query->whereKeyNot($ignoreScheduleId))
            ->lockForUpdate();

        if ((clone $baseQuery)->where('instructor_id', $instructorId)->exists()) {
            throw new DomainActionException('Instruktur sudah terjadwal pada tanggal dan jam yang sama di cabang lain atau cabang ini.');
        }

        if ((clone $baseQuery)->where('car_id', $carId)->exists()) {
            throw new DomainActionException('Mobil sudah terjadwal pada tanggal dan jam yang sama di cabang lain atau cabang ini.');
        }

        if ((clone $baseQuery)->where('student_id', $studentId)->exists()) {
            throw new DomainActionException('Siswa sudah memiliki jadwal aktif pada tanggal dan jam yang sama.');
        }
    }
}
