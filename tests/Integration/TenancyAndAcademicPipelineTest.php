<?php

use App\Enums\EnrollmentStatus;
use App\Enums\StudentImportStatus;
use App\Jobs\CommitStudentImportJob;
use App\Jobs\ParseStudentImportPreviewJob;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentImport;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('runs full academic onboarding, queued csv import, and class roster sync end-to-end', function (): void {
    Storage::fake('local');

    // 1. Register a school via HTTP
    $this->post('/register-school', [
        'school_name' => 'Integration Prep',
        'school_slug' => 'integration-prep',
        'timezone' => 'UTC',
        'name' => 'Dean Integration',
        'email' => 'dean@integration.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect('/dashboard');

    $school = School::query()->where('slug', 'integration-prep')->firstOrFail();
    $admin = User::query()->withoutGlobalScopes()->where('email', 'dean@integration.test')->firstOrFail();
    $admin->markEmailAsVerified();
    $teacher = User::factory()->forSchool($school)->teacher()->create(['name' => 'Mr. Integration']);

    // 2. Build academic structure via HTTP endpoints
    $this->actingAs($admin)->post('/academics/school-years', [
        'name' => '2026-2027',
        'starts_on' => '2026-08-15',
        'ends_on' => '2027-05-30',
        'is_current' => true,
    ])->assertRedirect('/academics');

    [$year, $grade, $subject] = app(TenantContext::class)->runForSchool($school, function () use ($admin): array {
        $year = SchoolYear::query()->firstOrFail();

        $this->actingAs($admin)->post('/academics/terms', [
            'school_year_id' => $year->id,
            'name' => 'Q1',
            'sequence' => 1,
            'starts_on' => '2026-08-15',
            'ends_on' => '2026-10-30',
            'is_current' => true,
        ])->assertRedirect('/academics');

        $this->actingAs($admin)->post('/academics/grade-levels', [
            'name' => 'Grade 9',
            'code' => 'G9',
            'sort_order' => 9,
        ])->assertRedirect('/academics');

        $this->actingAs($admin)->post('/academics/subjects', [
            'code' => 'SCI-9',
            'name' => 'Science 9',
        ])->assertRedirect('/academics');

        return [
            $year,
            GradeLevel::query()->firstOrFail(),
            Subject::query()->firstOrFail(),
        ];
    });

    $this->actingAs($admin)->post('/academics/sections', [
        'school_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'adviser_user_id' => $teacher->id,
        'name' => 'Section Newton',
    ])->assertRedirect('/academics');

    [$term, $section] = app(TenantContext::class)->runForSchool($school, fn (): array => [
        Term::query()->firstOrFail(),
        Section::query()->firstOrFail(),
    ]);

    $this->actingAs($admin)->post('/classes', [
        'term_id' => $term->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'room' => 'Lab 1',
    ])->assertRedirect();

    $schoolClass = app(TenantContext::class)->runForSchool($school, fn (): SchoolClass => SchoolClass::query()->firstOrFail());

    // 3. Import two students via CSV wizard (sync queue executes preview + commit jobs)
    $csv = implode("\n", [
        'student_number,first_name,last_name,email,school_year,grade_level_code,section_name,guardian_first_name,guardian_last_name,guardian_email,guardian_phone,guardian_relationship',
        'INT-1,Ada,Lovelace,ada@integration.test,2026-2027,G9,Section Newton,Anne,Byron,anne@family.test,555-1111,mother',
        'INT-2,Alan,Turing,alan@integration.test,2026-2027,G9,Section Newton,,,,,',
    ]);

    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($admin)
        ->post('/students/imports', ['csv_file' => $file]);

    $import = app(TenantContext::class)->runForSchool($school, fn (): StudentImport => StudentImport::query()->latest()->firstOrFail());
    if ($import->status === StudentImportStatus::PendingPreview) {
        app()->call([new ParseStudentImportPreviewJob($import->id, $school->id), 'handle']);
    }

    $this->actingAs($admin)
        ->post("/students/imports/{$import->id}/confirm");

    if ($import->fresh()->status !== StudentImportStatus::Completed) {
        app()->call([new CommitStudentImportJob($import->id, $school->id), 'handle']);
    }

    // 4. Bulk sync section roster into the class and verify teacher sees both students
    $this->actingAs($admin)
        ->post("/classes/{$schoolClass->id}/enrollments/sync-section")
        ->assertRedirect("/classes/{$schoolClass->id}");

    app(TenantContext::class)->runForSchool($school, function () use ($schoolClass): void {
        expect(Student::query()->count())->toBe(2)
            ->and(Enrollment::query()->where('school_class_id', $schoolClass->id)->where('status', EnrollmentStatus::Enrolled)->count())->toBe(2);
    });

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academics/classes/Show')
            ->has('enrollments', 2)
            ->where('enrollments.0.studentName', 'Lovelace, Ada')
            ->where('enrollments.1.studentName', 'Turing, Alan'));
});
