<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->numerify('sales####'),
            'phone' => fake()->numerify('08##########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Karyawan,
            'is_active' => true,
            'remember_token' => null,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => UserRole::SuperAdmin]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
