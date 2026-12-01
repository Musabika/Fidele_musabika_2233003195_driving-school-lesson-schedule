<?php

namespace Database\Factories;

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
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName().' '.fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Student,
            'phone' => fake()->numerify('+250 78# ### ###'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Student,
            'license_number' => 'PRV-'.fake()->unique()->numerify('######'),
        ]);
    }

    public function instructor(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Instructor,
            'license_number' => 'INS-'.fake()->unique()->numerify('#####'),
            'bio' => fake()->sentence(14),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
