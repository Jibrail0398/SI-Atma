<?php

namespace Database\Factories;

use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'packet_id' => Packet::factory(),
            'branch' => fake()->randomElement(Branch::cases()),
            'amount' => function (array $attributes): int {
                $packetId = $attributes['packet_id'] ?? null;

                if ($packetId instanceof Packet) {
                    return $packetId->price;
                }

                if (is_int($packetId) || (is_string($packetId) && is_numeric($packetId))) {
                    return Packet::withTrashed()->find((int) $packetId)?->price ?? 800000;
                }

                return 800000;
            },
            'payment_method' => PaymentMethod::Transfer,
            'payment_evidence' => 'payments/dummy-evidence.jpg',
            'status' => PaymentStatus::Approved,
        ];
    }

    /**
     * Set the payment status to approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Approved,
        ]);
    }

    /**
     * Set the payment status to rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Rejected,
        ]);
    }

    /**
     * Set the payment method to transfer with a sample evidence path.
     */
    public function transfer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Transfer,
            'payment_evidence' => $attributes['payment_evidence'] ?? 'payments/dummy-evidence.jpg',
        ]);
    }

    /**
     * Set the payment method to cash without payment evidence.
     */
    public function cash(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Cash,
            'payment_evidence' => null,
        ]);
    }

    /**
     * Set the transaction branch.
     */
    public function forBranch(Branch $branch): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch' => $branch,
        ]);
    }
}
