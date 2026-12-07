<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Scopes\SchoolScope;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'term_id' => fn (array $attributes): int => Term::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'section_id' => function (array $attributes): int {
                $term = Term::query()
                    ->withoutGlobalScope(SchoolScope::class)
                    ->findOrFail($attributes['term_id']);

                return Section::factory()->create([
                    'school_id' => $attributes['school_id'],
                    'school_year_id' => $term->school_year_id,
                ])->id;
            },
            'subject_id' => fn (array $attributes): int => Subject::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'teacher_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::Teacher,
            ])->id,
            'room' => 'Room '.fake()->numberBetween(101, 315),
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }
}
