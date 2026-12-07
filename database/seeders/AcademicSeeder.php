<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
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
                $teacher = User::query()
                    ->where('role', UserRole::Teacher)
                    ->first();

                $schoolYear = SchoolYear::query()->firstOrCreate(
                    ['school_id' => $school->id, 'name' => '2026-2027'],
                    [
                        'starts_on' => '2026-08-17',
                        'ends_on' => '2027-05-28',
                        'is_current' => true,
                    ],
                );

                $term1 = Term::query()->firstOrCreate(
                    ['school_id' => $school->id, 'school_year_id' => $schoolYear->id, 'name' => 'Quarter 1'],
                    [
                        'sequence' => 1,
                        'starts_on' => '2026-08-17',
                        'ends_on' => '2026-10-23',
                        'is_current' => true,
                    ],
                );

                $grade7 = GradeLevel::query()->firstOrCreate(
                    ['school_id' => $school->id, 'code' => 'G7'],
                    ['name' => 'Grade 7', 'sort_order' => 7],
                );

                $sectionA = Section::query()->firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'school_year_id' => $schoolYear->id,
                        'grade_level_id' => $grade7->id,
                        'name' => 'Section A',
                    ],
                    [
                        'adviser_user_id' => $teacher?->id,
                        'capacity' => 35,
                    ],
                );

                $math = Subject::query()->firstOrCreate(
                    ['school_id' => $school->id, 'code' => 'MATH-7'],
                    ['name' => 'Mathematics 7', 'description' => 'Core Grade 7 Mathematics', 'is_active' => true],
                );

                if ($teacher !== null) {
                    SchoolClass::query()->firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'term_id' => $term1->id,
                            'section_id' => $sectionA->id,
                            'subject_id' => $math->id,
                        ],
                        [
                            'teacher_id' => $teacher->id,
                            'room' => 'Room 201',
                        ],
                    );
                }
            });
        });
    }
}
