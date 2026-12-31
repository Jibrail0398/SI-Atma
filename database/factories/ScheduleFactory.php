<?php

namespace Database\Factories;

use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Models\Car;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch' => fake()->randomElement(Branch::cases()),
            'session_date' => fake()->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d'),
            'time_slot' => fake()->randomElement(Schedule::TIME_SLOTS),
            'instructor_id' => User::factory()->instructor(),
            'student_id' => Student::factory(),
            'car_id' => function (array $attributes): CarFactory {
                $studentId = $attributes['student_id'] ?? null;

                if ($studentId instanceof Student) {
                    $carType = $studentId->packet?->car_type;

                    if ($carType !== null) {
                        return Car::factory()->state(['car_type' => $carType]);
                    }
                }

                if (is_int($studentId) || (is_string($studentId) && is_numeric($studentId))) {
                    $carType = Student::withTrashed()
                        ->find((int) $studentId)
                        ?->packet
                        ?->car_type;

                    if ($carType !== null) {
                        return Car::factory()->state(['car_type' => $carType]);
                    }
                }

                return Car::factory();
            },
            'night_fee' => fn (array $attributes): int => Schedule::nightFeeForSlot((string) $attributes['time_slot']),
            'status' => ScheduleStatus::OnGoing,
        ];
    }

    /**
     * Set the schedule status to not_started.
     */
    public function notStarted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScheduleStatus::NotStarted,
        ]);
    }

    /**
     * Set the schedule status to on_going.
     */
    public function onGoing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScheduleStatus::OnGoing,
        ]);
    }

    /**
     * Set the schedule status to complete.
     */
    public function complete(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScheduleStatus::Complete,
        ]);
    }

    /**
     * Set the schedule status to cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScheduleStatus::Cancelled,
        ]);
    }

    /**
     * Pick one of the 9 daytime non-break session slots (night_fee = 0).
     */
    public function daySlot(): static
    {
        $daySlots = array_values(array_diff(Schedule::TIME_SLOTS, Schedule::NIGHT_TIME_SLOTS));

        return $this->state(fn (array $attributes): array => [
            'time_slot' => fake()->randomElement($daySlots),
        ]);
    }

    /**
     * Pick one of the 3 evening session slots (night_fee = 5000).
     */
    public function nightSlot(): static
    {
        return $this->state(fn (array $attributes): array => [
            'time_slot' => fake()->randomElement(Schedule::NIGHT_TIME_SLOTS),
        ]);
    }

    /**
     * Set the schedule branch.
     */
    public function forBranch(Branch $branch): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch' => $branch,
        ]);
    }
}
