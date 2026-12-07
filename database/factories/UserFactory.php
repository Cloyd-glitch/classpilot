<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\School;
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

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Teacher,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => null,
            'role' => UserRole::SuperAdmin,
        ]);
    }

    public function schoolAdmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::SchoolAdmin,
        ]);
    }

    public function teacher(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Teacher,
        ]);
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Student,
        ]);
    }

    public function parent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Parent,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
