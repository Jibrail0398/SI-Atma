<?php

namespace Database\Factories;

use App\Enums\CarType;
use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand' => fake()->randomElement([
                'Toyota Avanza',
                'Honda Brio',
                'Daihatsu Sigra',
                'Toyota Agya',
                'Daihatsu Ayla',
                'Suzuki Ertiga',
            ]),
            'license_plate' => strtoupper(fake()->unique()->bothify('T #### ??')),
            'car_type' => fake()->randomElement(CarType::cases()),
            'photo' => null,
        ];
    }

    /**
     * Set the car transmission type to matic.
     */
    public function matic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'car_type' => CarType::Matic,
        ]);
    }

    /**
     * Set the car transmission type to manual.
     */
    public function manual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'car_type' => CarType::Manual,
        ]);
    }
}
