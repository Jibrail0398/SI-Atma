<?php

namespace Database\Factories;

use App\Enums\Branch;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->numerify('08##########'),
            'branch' => UserBranch::All,
            'available_branches' => null,
            'address' => fake()->address(),
            'role' => UserRole::Instructor,
            'photo' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Set the user's role to superadmin.
     */
    public function superadmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Superadmin,
        ]);
    }

    /**
     * Set the user's role to admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Set the user's role to instructor.
     */
    public function instructor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Instructor,
        ]);
    }

    /**
     * Set the user's assigned branch.
     */
    public function forBranch(UserBranch $branch): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch' => $branch,
        ]);
    }

    /**
     * Set the specific branches where an instructor is willing to teach.
     *
     * @param  list<Branch>  $branches
     */
    public function forTeachingBranches(array $branches): static
    {
        $values = array_values(array_unique(array_map(
            static fn (Branch $branch): string => $branch->value,
            $branches
        )));

        return $this->state(fn (array $attributes): array => [
            'branch' => count($values) === 1 ? UserBranch::from($values[0]) : UserBranch::All,
            'available_branches' => $values,
        ]);
    }
}
