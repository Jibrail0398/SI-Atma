<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['branch', 'session_date', 'time_slot', 'instructor_id', 'student_id', 'car_id', 'night_fee', 'status'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory, LogsActivity, SoftDeletes {
        SoftDeletes::forceDelete as protected performForceDelete;
    }

    /**
     * Valid non-break 1-hour session slots.
     *
     * @var list<string>
     */
    public const TIME_SLOTS = [
        '07:00-08:00',
        '08:00-09:00',
        '09:00-10:00',
        '10:00-11:00',
        '11:00-12:00',
        '13:00-14:00',
        '14:00-15:00',
        '15:00-16:00',
        '16:00-17:00',
        '17:00-18:00',
        '18:00-19:00',
        '19:00-20:00',
    ];

    /**
     * Evening session slots subject to the additional night fee.
     *
     * @var list<string>
     */
    public const NIGHT_TIME_SLOTS = [
        '17:00-18:00',
        '18:00-19:00',
        '19:00-20:00',
    ];

    /**
     * Additional night session fee in Rupiah.
     */
    public const NIGHT_FEE_AMOUNT = 5000;

    /**
     * Calculate the night fee for a given time slot.
     */
    public static function nightFeeForSlot(string $timeSlot): int
    {
        return in_array($timeSlot, self::NIGHT_TIME_SLOTS, true) ? self::NIGHT_FEE_AMOUNT : 0;
    }

    /**
     * Parse the start and end Carbon instances for a session date and time slot.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function sessionTimeRange(string $sessionDate, string $timeSlot): array
    {
        [$startTime, $endTime] = explode('-', $timeSlot);
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $start = Carbon::parse("{$sessionDate} {$startTime}", $timezone);
        $end = Carbon::parse("{$sessionDate} {$endTime}", $timezone);

        return [$start, $end];
    }

    /**
     * Resolve the automatic schedule status based on current time relative to the session window.
     */
    public static function resolveStatusForTime(
        string $sessionDate,
        string $timeSlot,
        ?CarbonInterface $now = null,
    ): ScheduleStatus {
        [$start, $end] = self::sessionTimeRange($sessionDate, $timeSlot);
        $current = $now !== null
            ? Carbon::instance($now)->setTimezone($start->getTimezone())
            : now()->setTimezone($start->getTimezone());

        if ($current->lt($start)) {
            return ScheduleStatus::NotStarted;
        }

        if ($current->lt($end)) {
            return ScheduleStatus::OnGoing;
        }

        return ScheduleStatus::Complete;
    }

    /**
     * Determine whether the session end time has passed at the given moment.
     */
    public static function hasEndedAt(
        string $sessionDate,
        string $timeSlot,
        ?CarbonInterface $now = null,
    ): bool {
        [, $end] = self::sessionTimeRange($sessionDate, $timeSlot);
        $current = $now !== null
            ? Carbon::instance($now)->setTimezone($end->getTimezone())
            : now()->setTimezone($end->getTimezone());

        return $current->gte($end);
    }

    /**
     * Force a hard delete on a soft deleted model while resetting state if restricted.
     */
    public function forceDelete(): ?bool
    {
        try {
            return $this->performForceDelete();
        } finally {
            $this->forceDeleting = false;
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch' => Branch::class,
            'session_date' => 'date',
            'night_fee' => 'integer',
            'status' => ScheduleStatus::class,
        ];
    }

    /**
     * Get the instructor assigned to the schedule, including soft-deleted users.
     *
     * @return BelongsTo<User, $this>
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id')->withTrashed();
    }

    /**
     * Get the student assigned to the schedule, including soft-deleted students.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /**
     * Get the car assigned to the schedule, including soft-deleted cars.
     *
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }
}
