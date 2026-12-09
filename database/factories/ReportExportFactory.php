<?php

namespace Database\Factories;

use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportExport>
 */
class ReportExportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'requested_by_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::SchoolAdmin,
            ])->id,
            'type' => ReportType::AttendanceSummary,
            'status' => ReportExportStatus::Pending,
            'title' => 'Attendance summary',
            'school_class_id' => fn (array $attributes): int => SchoolClass::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'disk' => 'local',
        ];
    }

    public function forSchool(School $school, ?User $requestedBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
            'requested_by_user_id' => $requestedBy?->id ?? User::factory()->forSchool($school)->schoolAdmin(),
        ]);
    }

    public function attendanceSummaryFor(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'type' => ReportType::AttendanceSummary,
            'title' => 'Attendance summary',
            'school_class_id' => $schoolClass->id,
            'term_id' => null,
            'section_id' => null,
            'student_id' => null,
        ]);
    }

    public function reportCardFor(Student $student, Term $term): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $student->school_id,
            'type' => ReportType::ReportCard,
            'title' => 'Report card',
            'term_id' => $term->id,
            'student_id' => $student->id,
            'section_id' => null,
            'school_class_id' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReportExportStatus::Completed,
            'storage_path' => "reports/{$attributes['school_id']}/".fake()->uuid().'.pdf',
            'filename' => 'report.pdf',
            'file_size' => 1024,
            'completed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReportExportStatus::Failed,
            'error_message' => 'The report could not be generated.',
            'completed_at' => now(),
        ]);
    }
}
