<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_class_id' => fn (array $attributes): int => SchoolClass::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'student_id' => fn (array $attributes): int => Student::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'status' => EnrollmentStatus::Enrolled,
            'enrolled_at' => now(),
            'dropped_at' => null,
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
        ]);
    }
}
