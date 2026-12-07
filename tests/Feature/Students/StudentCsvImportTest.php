<?php

use App\Enums\StudentImportRowStatus;
use App\Enums\StudentImportStatus;
use App\Jobs\CommitStudentImportJob;
use App\Jobs\ParseStudentImportPreviewJob;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentImport;
use App\Models\StudentImportRow;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('allows a school admin to download the import template and open the import page', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/students/imports')
        ->assertOk()
        ->assertSee('Student CSV Import');

    $response = $this->actingAs($admin)
        ->get('/students/imports/template.csv')
        ->assertOk();

    expect($response->streamedContent())
        ->toContain('student_number,first_name,last_name,email');
});

it('queues preview parsing, validates valid and invalid rows, exports neutralized error report, and commits valid rows', function (): void {
    Storage::fake('local');
    Queue::fake();

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $year = SchoolYear::factory()->forSchool($school)->current()->create(['name' => '2026-2027']);
    $grade = GradeLevel::factory()->forSchool($school)->create(['code' => 'G7', 'name' => 'Grade 7']);
    $section = Section::factory()->forSchool($school)->create([
        'school_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name' => 'Section A',
    ]);

    Student::factory()->forSchool($school)->create(['student_number' => 'EXISTING-1']);

    $csvContent = implode("\n", [
        "\xEF\xBB\xBFstudent_number,first_name,last_name,email,school_year,grade_level_code,section_name,guardian_first_name,guardian_last_name,guardian_email,guardian_phone,guardian_relationship",
        'NEW-101,Clara,Oswald,clara@school.edu,2026-2027,G7,Section A,Martha,Oswald,martha@family.test,555-0199,mother',
        'NEW-102,Danny,Pink,,2026-2027,G7,Section A,,,,,',
        'EXISTING-1,Dup,Student,dup@school.edu,2026-2027,G7,Section A,,,,,',
        'NEW-103,=FormulaName,BadSection,not-an-email,2026-2027,G7,Missing Section,,,,,',
    ]);

    $file = UploadedFile::fake()->createWithContent('roster.csv', $csvContent);

    $component = Livewire::actingAs($admin)
        ->test('students.student-import-wizard')
        ->set('csvFile', $file)
        ->call('uploadCsv')
        ->assertHasNoErrors();

    Queue::assertPushed(ParseStudentImportPreviewJob::class);

    $import = app(TenantContext::class)->runForSchool(
        $school,
        fn (): StudentImport => StudentImport::query()->latest()->firstOrFail(),
    );

    expect($import->status)->toBe(StudentImportStatus::PendingPreview);

    // Execute queued preview job
    app()->call([new ParseStudentImportPreviewJob($import->id, $school->id), 'handle']);

    $import->refresh();
    expect($import->status)->toBe(StudentImportStatus::PreviewReady)
        ->and($import->total_rows)->toBe(4)
        ->and($import->valid_rows)->toBe(2)
        ->and($import->error_rows)->toBe(2);

    // Download error report CSV and verify formula neutralization
    $errorResponse = $this->actingAs($admin)
        ->get("/students/imports/{$import->id}/errors.csv")
        ->assertOk();

    $errorCsv = $errorResponse->streamedContent();
    expect($errorCsv)
        ->toContain('EXISTING-1')
        ->toContain("'=FormulaName")
        ->toContain('already exists')
        ->toContain('could not be matched')
        ->not->toContain('NEW-101');

    // Confirm import and run queued commit job
    $component->call('confirmImport')->assertHasNoErrors();
    Queue::assertPushed(CommitStudentImportJob::class);

    app()->call([new CommitStudentImportJob($import->id, $school->id), 'handle']);

    $import->refresh();
    expect($import->status)->toBe(StudentImportStatus::Completed)
        ->and($import->imported_rows)->toBe(2)
        ->and($import->error_rows)->toBe(2);

    app(TenantContext::class)->runForSchool($school, function () use ($section, $import): void {
        $clara = Student::query()->with('guardians')->where('student_number', 'NEW-101')->first();
        $danny = Student::query()->where('student_number', 'NEW-102')->first();

        expect($clara)->not->toBeNull()
            ->and($clara->section_id)->toBe($section->id)
            ->and($clara->guardians)->toHaveCount(1)
            ->and($clara->guardians->first()->email)->toBe('martha@family.test')
            ->and($danny)->not->toBeNull()
            ->and($danny->section_id)->toBe($section->id)
            ->and(Student::query()->where('student_number', 'NEW-103')->exists())->toBeFalse()
            ->and(StudentImportRow::query()->where('student_import_id', $import->id)->where('status', StudentImportRowStatus::Imported)->count())->toBe(2);
    });
});

it('flags missing required csv headers cleanly', function (): void {
    Storage::fake('local');

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $file = UploadedFile::fake()->createWithContent('bad_headers.csv', "first_name,email\nAlex,alex@test.com");

    Livewire::actingAs($admin)
        ->test('students.student-import-wizard')
        ->set('csvFile', $file)
        ->call('uploadCsv');

    $import = app(TenantContext::class)->runForSchool(
        $school,
        fn (): StudentImport => StudentImport::query()->latest()->firstOrFail(),
    );

    ParseStudentImportPreviewJob::dispatchSync($import->id, $school->id);

    $import->refresh();
    expect($import->status)->toBe(StudentImportStatus::Failed)
        ->and($import->error_summary)->toContain('student_number')
        ->and($import->error_summary)->toContain('last_name');
});

it('forbids non-admin roles and isolates imports and sections across schools', function (): void {
    Storage::fake('local');

    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $studentA = User::factory()->forSchool($schoolA)->student()->create();

    // Section only exists in School B
    Section::factory()->forSchool($schoolB)->create(['name' => 'School B Exclusive']);

    $importB = StudentImport::factory()->forSchool($schoolB)->create();

    // Non-admin blocked
    foreach ([$teacherA, $studentA] as $nonAdmin) {
        $this->actingAs($nonAdmin)->get('/students/imports')->assertForbidden();
        $this->actingAs($nonAdmin)->get('/students/imports/template.csv')->assertForbidden();
    }

    // School A cannot access School B's import error report
    $this->actingAs($adminA)
        ->get("/students/imports/{$importB->id}/errors.csv")
        ->assertNotFound();

    expect($adminA->can('view', $importB))->toBeFalse();

    // School A CSV referencing School B's section cannot resolve it
    $file = UploadedFile::fake()->createWithContent(
        'cross.csv',
        "student_number,first_name,last_name,section_name\nX-1,Jane,Doe,School B Exclusive",
    );

    Livewire::actingAs($adminA)
        ->test('students.student-import-wizard')
        ->set('csvFile', $file)
        ->call('uploadCsv');

    $importA = app(TenantContext::class)->runForSchool(
        $schoolA,
        fn (): StudentImport => StudentImport::query()->latest()->firstOrFail(),
    );

    ParseStudentImportPreviewJob::dispatchSync($importA->id, $schoolA->id);

    $importA->refresh();
    expect($importA->valid_rows)->toBe(0)
        ->and($importA->error_rows)->toBe(1);
});
