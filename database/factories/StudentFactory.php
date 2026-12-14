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
            'status' => StudentStatus::Active,
            'remaining_quota' => function (array $attributes): int {
                $status = $attributes['status'] ?? StudentStatus::Active;

                if ($status !== StudentStatus::Active) {
                    return 0;
                }

                return $this->activeQuotaForPacket($attributes['packet_id'] ?? null);
            },
        ];
    }

    /**
     * Set the student's status to active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudentStatus::Active,
            'remaining_quota' => is_int($attributes['remaining_quota'] ?? null) && $attributes['remaining_quota'] > 0
                ? $attributes['remaining_quota']
                : fn (array $resolved): int => $this->activeQuotaForPacket($resolved['packet_id'] ?? null),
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

    /**
     * Derive a valid active remaining quota within 1..packet->training_quota.
     */
    private function activeQuotaForPacket(mixed $packetId): int
    {
        $trainingQuota = 5;

        if ($packetId instanceof Packet) {
            $trainingQuota = $packetId->training_quota;
        } elseif (is_int($packetId) || (is_string($packetId) && is_numeric($packetId))) {
            $trainingQuota = Packet::withTrashed()->find((int) $packetId)?->training_quota ?? 5;
        }

        return fake()->numberBetween(1, max(1, $trainingQuota));
    }
}
