<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'invited_by_user_id' => function (array $attributes): int {
                return User::factory()->create([
                    'school_id' => $attributes['school_id'],
                    'role' => UserRole::SchoolAdmin,
                ])->id;
            },
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Teacher,
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => now()->addDays(7),
            'accepted_at' => null,
        ];
    }

    public function forSchool(School $school, ?User $invitedBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
            'invited_by_user_id' => $invitedBy?->id ?? User::factory()->forSchool($school)->schoolAdmin(),
        ]);
    }

    public function withPlainToken(string $plainToken): static
    {
        return $this->state(fn (array $attributes): array => [
            'token_hash' => hash('sha256', $plainToken),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subHour(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'accepted_at' => now()->subMinute(),
        ]);
    }
}
