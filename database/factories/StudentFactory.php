<?php

namespace Database\Factories;

use App\Enums\Branch;
use App\Enums\StudentStatus;
use App\Models\Packet;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'branch' => fake()->randomElement(Branch::cases()),
            'packet_id' => Packet::factory(),
            'remaining_quota' => fake()->numberBetween(1, 10),
            'status' => StudentStatus::Active,
        ];
    }

    /**
     * Set the student's status to active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudentStatus::Active,
            'remaining_quota' => max(1, (int) ($attributes['remaining_quota'] ?? 5)),
        ]);
    }

    /**
     * Set the student's status to complete with zero remaining quota.
     */
    public function complete(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudentStatus::Complete,
            'remaining_quota' => 0,
        ]);
    }

    /**
     * Set the student's status to expired with zero remaining quota.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudentStatus::Expired,
            'remaining_quota' => 0,
        ]);
    }

    /**
     * Set the student's registered branch.
     */
    public function forBranch(Branch $branch): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch' => $branch,
        ]);
    }
}
