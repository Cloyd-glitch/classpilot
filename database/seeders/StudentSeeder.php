<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(TenantContext::class)->withoutTenancy(function (): void {
            $school = School::query()->where('slug', 'lincoln')->first();

            if ($school === null) {
                return;
            }

            app(TenantContext::class)->runForSchool($school, function () use ($school): void {
                $section = Section::query()->where('name', 'Section A')->first();
                $studentUser = User::query()->where('email', 'student@lincoln.test')->first();
                $parentUser = User::query()->where('email', 'parent@lincoln.test')->first();
                $mathClass = SchoolClass::query()->first();

                $student = Student::query()->firstOrCreate(
                    ['school_id' => $school->id, 'student_number' => 'LIN-2026-001'],
                    [
                        'user_id' => $studentUser?->id,
                        'section_id' => $section?->id,
                        'first_name' => 'Alex',
                        'last_name' => 'Student',
                        'email' => 'student@lincoln.test',
                        'status' => StudentStatus::Active,
                    ],
                );

                $guardian = Guardian::query()->firstOrCreate(
                    ['school_id' => $school->id, 'email' => 'parent@lincoln.test'],
                    [
                        'user_id' => $parentUser?->id,
                        'first_name' => 'Jordan',
                        'last_name' => 'Parent',
                        'phone' => '555-0100',
                    ],
                );

                $student->guardians()->syncWithoutDetaching([
                    $guardian->id => [
                        'school_id' => $school->id,
                        'relationship' => GuardianRelationship::Guardian->value,
                        'is_primary' => true,
                    ],
                ]);

                if ($mathClass !== null) {
                    Enrollment::query()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'school_class_id' => $mathClass->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'status' => EnrollmentStatus::Enrolled,
                            'enrolled_at' => now(),
                        ],
                    );
                }
            });
        });
    }
}
