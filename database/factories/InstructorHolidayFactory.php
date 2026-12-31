<?php

namespace Database\Factories;

use App\Models\InstructorHoliday;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstructorHoliday>
 */
class InstructorHolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instructor_id' => User::factory()->instructor(),
            'holiday_date' => fake()->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d'),
            'reason' => fake()->optional()->sentence(3),
        ];
    }
}
