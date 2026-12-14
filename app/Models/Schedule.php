<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\Branch;
use App\Enums\ScheduleStatus;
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
