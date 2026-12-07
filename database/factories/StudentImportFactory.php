<?php

namespace Database\Factories;

use App\Enums\StudentImportStatus;
use App\Enums\UserRole;
use App\Models\School;
use App\Models\StudentImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentImport>
 */
class StudentImportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'uploaded_by_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::SchoolAdmin,
            ])->id,
            'original_filename' => 'students.csv',
            'storage_path' => 'imports/1/students.csv',
            'status' => StudentImportStatus::PreviewReady,
            'total_rows' => 0,
            'valid_rows' => 0,
            'error_rows' => 0,
            'imported_rows' => 0,
            'error_summary' => null,
            'completed_at' => null,
        ];
    }

    public function forSchool(School $school, ?User $uploadedBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
            'uploaded_by_user_id' => $uploadedBy?->id ?? User::factory()->forSchool($school)->schoolAdmin(),
        ]);
    }
}
