<?php

namespace Database\Factories;

use App\Enums\CarType;
use App\Models\Packet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Packet>
 */
class PacketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quota = fake()->randomElement([5, 8, 10, 12]);

        return [
            'name' => sprintf('Paket Kursus %d Jam', $quota),
            'training_quota' => $quota,
            'price' => $quota * 80000,
            'car_type' => fake()->randomElement(CarType::cases()),
            'best_seller' => false,
        ];
    }

    /**
     * Set the packet transmission type to matic.
     */
    public function matic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'car_type' => CarType::Matic,
        ]);
    }

    /**
     * Set the packet transmission type to manual.
     */
    public function manual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'car_type' => CarType::Manual,
        ]);
    }

    /**
     * Mark the packet as best seller.
     */
    public function bestSeller(bool $bestSeller = true): static
    {
        return $this->state(fn (array $attributes): array => [
            'best_seller' => $bestSeller,
        ]);
    }
}
