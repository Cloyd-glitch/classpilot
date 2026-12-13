<?php

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Jobs\GenerateReportExportJob;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Scopes\SchoolScope;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\Reports\AttendanceSummaryReportBuilder;
use App\Services\Reports\ReportCardBuilder;
use App\Services\Reports\ReportExportGenerator;
use App\Services\Reports\ReportPdfRenderer;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function reportExportsFor(School $school): Collection
{
    return ReportExport::query()->withoutGlobalScope(SchoolScope::class)->where('school_id', $school->id)->get();
}

function recordAttendance(SchoolClass $schoolClass, Student $student, string $date, AttendanceStatus $status): void
{
    $session = AttendanceSession::query()
        ->withoutGlobalScope(SchoolScope::class)
        ->where('school_class_id', $schoolClass->id)
        ->whereDate('recorded_date', $date)
        ->first()
        ?? AttendanceSession::factory()->forClass($schoolClass)->create(['recorded_date' => $date]);

    AttendanceRecord::factory()->create([
        'school_id' => $schoolClass->school_id,
        'attendance_session_id' => $session->id,
        'school_class_id' => $schoolClass->id,
        'student_id' => $student->id,
        'status' => $status,
    ]);
}

beforeEach(function (): void {
    Storage::fake('local');
});

it('shows the reports page to admins and teachers but not to students or parents', function (): void {
    $school = School::factory()->create();

    $this->actingAs(User::factory()->forSchool($school)->schoolAdmin()->create())
        ->get('/reports')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/Index')
            ->where('isAdmin', true));

    $this->actingAs(User::factory()->forSchool($school)->teacher()->create())
        ->get('/reports')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/Index')
            ->where('isAdmin', false)
            ->has('sections', 0)
            ->has('students', 0));

    $this->actingAs(User::factory()->forSchool($school)->student()->create())->get('/reports')->assertForbidden();
    $this->actingAs(User::factory()->forSchool($school)->parent()->create())->get('/reports')->assertForbidden();
    $this->actingAs(User::factory()->forSchool($school)->parent()->create())
        ->post('/reports', ['type' => ReportType::AttendanceSummary->value])
        ->assertForbidden();
});

it('queues a section report card request with scalar ids for the worker', function (): void {
    Queue::fake();

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    $this->actingAs($admin)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $schoolClass->term_id,
            'section_id' => $schoolClass->section_id,
        ])
        ->assertRedirect(route('reports.index'))
        ->assertSessionHasNoErrors();

    $reportExport = reportExportsFor($school)->sole();

    expect($reportExport->status)->toBe(ReportExportStatus::Pending)
        ->and($reportExport->type)->toBe(ReportType::ReportCard)
        ->and($reportExport->section_id)->toBe($schoolClass->section_id)
        ->and($reportExport->requested_by_user_id)->toBe($admin->id);

    Queue::assertPushed(
        GenerateReportExportJob::class,
        fn (GenerateReportExportJob $job): bool => $job->reportExportId === $reportExport->id && $job->schoolId === $school->id,
    );

    $this->actingAs($admin)->get(route('reports.download', $reportExport))->assertNotFound();
});

it('generates an attendance summary pdf on the private disk and lets the teacher download it', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create();
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);
    recordAttendance($schoolClass, $student, '2026-10-05', AttendanceStatus::Present);

    $this->actingAs($teacher)
        ->post('/reports', [
            'type' => ReportType::AttendanceSummary->value,
            'school_class_id' => $schoolClass->id,
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
        ])
        ->assertSessionHasNoErrors();

    $reportExport = reportExportsFor($school)->sole();

    expect($reportExport->status)->toBe(ReportExportStatus::Completed)
        ->and($reportExport->storage_path)->toStartWith("reports/{$school->id}/")
        ->and($reportExport->filename)->toEndWith('.pdf')
        ->and($reportExport->date_from->toDateString())->toBe('2026-10-01');

    Storage::disk('local')->assertExists($reportExport->storage_path);
    expect(Storage::disk('local')->get($reportExport->storage_path))->toStartWith('%PDF-');

    $this->actingAs($teacher)
        ->get(route('reports.download', $reportExport))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload($reportExport->filename);

    $this->actingAs($teacher)
        ->get('/reports')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/Index')
            ->where('reportExports.data.0.isDownloadable', true)
            ->where('reportExports.data.0.title', $reportExport->title));
});

it('limits teachers to classes they teach and sections they advise', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $otherClass = SchoolClass::factory()->forSchool($school)->create();
    $otherSectionStudent = Student::factory()->forSchool($school)->create(['section_id' => $otherClass->section_id]);

    $this->actingAs($teacher)
        ->post('/reports', ['type' => ReportType::AttendanceSummary->value, 'school_class_id' => $otherClass->id])
        ->assertSessionHasErrors('school_class_id');

    $this->actingAs($teacher)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $otherClass->term_id,
            'section_id' => $otherClass->section_id,
        ])
        ->assertSessionHasErrors('section_id');

    $this->actingAs($teacher)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $otherClass->term_id,
            'student_id' => $otherSectionStudent->id,
        ])
        ->assertSessionHasErrors('student_id');

    expect(reportExportsFor($school))->toBeEmpty();

    Section::query()->withoutGlobalScope(SchoolScope::class)->whereKey($otherClass->section_id)->update(['adviser_user_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $otherClass->term_id,
            'section_id' => $otherClass->section_id,
        ])
        ->assertSessionHasNoErrors();

    expect(reportExportsFor($school)->sole()->status)->toBe(ReportExportStatus::Completed);
});

it('validates report requests', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $termFromAnotherYear = Term::factory()->forSchool($school)->create();

    $this->actingAs($admin)
        ->post('/reports', ['type' => 'payroll'])
        ->assertSessionHasErrors('type');

    $this->actingAs($admin)
        ->post('/reports', ['type' => ReportType::ReportCard->value, 'term_id' => $schoolClass->term_id])
        ->assertSessionHasErrors('section_id');

    $this->actingAs($admin)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $termFromAnotherYear->id,
            'section_id' => $schoolClass->section_id,
        ])
        ->assertSessionHasErrors('term_id');

    $this->actingAs($admin)
        ->post('/reports', [
            'type' => ReportType::AttendanceSummary->value,
            'school_class_id' => $schoolClass->id,
            'date_from' => '2026-10-31',
            'date_to' => '2026-10-01',
        ])
        ->assertSessionHasErrors('date_to');

    expect(reportExportsFor($school))->toBeEmpty();
});

it('builds report cards from published assessments only and term attendance', function (): void {
    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $otherTermClass = SchoolClass::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['section_id' => $schoolClass->section_id]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);
    Enrollment::factory()->forClass($otherTermClass)->create(['student_id' => $student->id]);

    $category = AssessmentCategory::factory()->forClass($schoolClass)->create(['name' => 'Exams', 'weight' => 100]);
    $published = Assessment::factory()->forCategory($category)->create(['max_points' => 100, 'is_published' => true]);
    $draft = Assessment::factory()->forCategory($category)->create(['max_points' => 100, 'is_published' => false]);
    AssessmentScore::factory()->create(['school_id' => $school->id, 'assessment_id' => $published->id, 'student_id' => $student->id, 'points_earned' => 90]);
    AssessmentScore::factory()->create(['school_id' => $school->id, 'assessment_id' => $draft->id, 'student_id' => $student->id, 'points_earned' => 10]);

    recordAttendance($schoolClass, $student, '2026-10-05', AttendanceStatus::Present);
    recordAttendance($schoolClass, $student, '2026-10-06', AttendanceStatus::Absent);
    recordAttendance($otherTermClass, $student, '2026-10-06', AttendanceStatus::Absent);

    [$cards, $html] = app(TenantContext::class)->runForSchool($school, function () use ($school, $schoolClass, $student): array {
        $term = Term::query()->with('schoolYear')->findOrFail($schoolClass->term_id);
        $cards = app(ReportCardBuilder::class)->build($term, Student::query()->whereKey($student->id)->get());

        return [$cards, view('reports.pdf.report-card', [
            'school' => $school,
            'term' => $term,
            'cards' => $cards,
            'generatedAt' => now(),
        ])->render()];
    });

    expect($cards)->toHaveCount(1)
        ->and($cards[0]['subjects'])->toHaveCount(1)
        ->and($cards[0]['subjects'][0]['percentage'])->toBe(90.0)
        ->and($cards[0]['general_average'])->toBe(90.0)
        ->and($cards[0]['attendance'])->toMatchArray(['present' => 1, 'absent' => 1, 'total' => 2, 'rate' => 50.0]);

    expect($html)->toContain($student->fullName())
        ->toContain('90.00%')
        ->toContain('Exams')
        ->toContain(e($school->name));
});

it('builds attendance summaries limited to the requested date range', function (): void {
    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $present = Student::factory()->forSchool($school)->create(['last_name' => 'Abad']);
    $absent = Student::factory()->forSchool($school)->create(['last_name' => 'Zamora']);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $present->id]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $absent->id]);

    recordAttendance($schoolClass, $present, '2026-10-05', AttendanceStatus::Present);
    recordAttendance($schoolClass, $absent, '2026-10-05', AttendanceStatus::Absent);
    recordAttendance($schoolClass, $present, '2026-11-05', AttendanceStatus::Absent);

    $build = fn (?string $from, ?string $to): array => app(TenantContext::class)->runForSchool(
        $school,
        fn (): array => app(AttendanceSummaryReportBuilder::class)->build(
            $schoolClass,
            $from !== null ? CarbonImmutable::parse($from) : null,
            $to !== null ? CarbonImmutable::parse($to) : null,
        ),
    );

    $october = $build('2026-10-01', '2026-10-31');

    expect($october['session_count'])->toBe(1)
        ->and(array_map(fn (array $row): string => $row['student']->last_name, $october['rows']))->toBe(['Abad', 'Zamora'])
        ->and($october['rows'][0]['summary'])->toMatchArray(['present' => 1, 'absent' => 0, 'rate' => 100.0])
        ->and($october['rows'][1]['summary'])->toMatchArray(['present' => 0, 'absent' => 1, 'rate' => 0.0])
        ->and($october['totals'])->toMatchArray(['present' => 1, 'absent' => 1, 'total' => 2, 'rate' => 50.0]);

    $allTime = $build(null, null);

    expect($allTime['session_count'])->toBe(2)
        ->and($allTime['rows'][0]['summary'])->toMatchArray(['present' => 1, 'absent' => 1, 'rate' => 50.0]);
});

it('marks the export as failed without leaking the exception when generation breaks', function (): void {
    $school = School::factory()->create();
    $reportExport = ReportExport::factory()->forSchool($school)->create();

    $this->mock(ReportExportGenerator::class)
        ->shouldReceive('generate')
        ->andThrow(new RuntimeException('SQLSTATE secret detail'));

    GenerateReportExportJob::dispatchSync($reportExport->id, $school->id);

    $reportExport = reportExportsFor($school)->sole();

    expect($reportExport->status)->toBe(ReportExportStatus::Failed)
        ->and($reportExport->error_message)->toBe(GenerateReportExportJob::FAILURE_MESSAGE)
        ->and($reportExport->storage_path)->toBeNull();
});

it('deletes the stored file when an export is deleted or pruned after the retention window', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $deleted = ReportExport::factory()->forSchool($school, $admin)->completed()->create();
    $expired = ReportExport::factory()->forSchool($school, $admin)->completed()->create(['created_at' => now()->subDays(31)]);
    $recent = ReportExport::factory()->forSchool($school, $admin)->completed()->create();

    foreach ([$deleted, $expired, $recent] as $reportExport) {
        Storage::disk('local')->put($reportExport->storage_path, '%PDF-1.7');
    }

    $this->actingAs($admin)
        ->delete(route('reports.destroy', $deleted))
        ->assertRedirect();

    $this->artisan('model:prune', ['--model' => [ReportExport::class]])->assertSuccessful();

    expect(reportExportsFor($school)->modelKeys())->toBe([$recent->id]);

    Storage::disk('local')->assertMissing($deleted->storage_path);
    Storage::disk('local')->assertMissing($expired->storage_path);
    Storage::disk('local')->assertExists($recent->storage_path);
});

it('keeps report card attendance for a dropped class out regardless of who else is in the export', function (): void {
    $school = School::factory()->create();
    $keptClass = SchoolClass::factory()->forSchool($school)->create();
    $droppedClass = SchoolClass::factory()->forSchool($school)->create([
        'term_id' => $keptClass->term_id,
        'section_id' => $keptClass->section_id,
    ]);
    $student = Student::factory()->forSchool($school)->create();
    $classmate = Student::factory()->forSchool($school)->create();
    Enrollment::factory()->forClass($keptClass)->create(['student_id' => $student->id]);
    Enrollment::factory()->forClass($droppedClass)->create(['student_id' => $student->id, 'status' => EnrollmentStatus::Dropped]);
    Enrollment::factory()->forClass($droppedClass)->create(['student_id' => $classmate->id]);

    recordAttendance($keptClass, $student, '2026-10-05', AttendanceStatus::Present);
    recordAttendance($droppedClass, $student, '2026-10-05', AttendanceStatus::Absent);

    $attendanceFor = fn (array $studentIds): array => app(TenantContext::class)->runForSchool($school, function () use ($keptClass, $studentIds, $student): array {
        $cards = app(ReportCardBuilder::class)->build(
            Term::query()->findOrFail($keptClass->term_id),
            Student::query()->whereKey($studentIds)->get(),
        );

        return collect($cards)->firstOrFail(fn (array $card): bool => $card['student']->is($student))['attendance'];
    });

    $alone = $attendanceFor([$student->id]);

    expect($alone)->toMatchArray(['present' => 1, 'absent' => 0, 'total' => 1])
        ->and($attendanceFor([$student->id, $classmate->id]))->toBe($alone);
});

it('lists archived students with attendance so rows add up to the class total', function (): void {
    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $active = Student::factory()->forSchool($school)->create();
    $archived = Student::factory()->forSchool($school)->create();
    $archivedWithoutRecords = Student::factory()->forSchool($school)->create();

    foreach ([$active, $archived, $archivedWithoutRecords] as $student) {
        Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);
    }

    recordAttendance($schoolClass, $active, '2026-10-05', AttendanceStatus::Present);
    recordAttendance($schoolClass, $archived, '2026-10-05', AttendanceStatus::Absent);
    $archived->delete();
    $archivedWithoutRecords->delete();

    $report = app(TenantContext::class)->runForSchool(
        $school,
        fn (): array => app(AttendanceSummaryReportBuilder::class)->build($schoolClass),
    );

    expect(collect($report['rows'])->map(fn (array $row): int => $row['student']->id)->sort()->values()->all())
        ->toBe(collect([$active->id, $archived->id])->sort()->values()->all())
        ->and($report['totals'])->toMatchArray(['present' => 1, 'absent' => 1, 'total' => 2]);
});

it('builds section report cards from the term roster and only from that section\'s classes', function (): void {
    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $newSection = Section::factory()->forSchool($school)->create();
    $transferred = Student::factory()->forSchool($school)->create(['section_id' => $newSection->id]);
    $neverEnrolled = Student::factory()->forSchool($school)->create(['section_id' => $schoolClass->section_id]);
    $newSectionClass = SchoolClass::factory()->forSchool($school)->create([
        'term_id' => $schoolClass->term_id,
        'section_id' => $newSection->id,
    ]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $transferred->id]);
    Enrollment::factory()->forClass($newSectionClass)->create(['student_id' => $transferred->id]);
    recordAttendance($schoolClass, $transferred, '2026-10-05', AttendanceStatus::Present);
    recordAttendance($newSectionClass, $transferred, '2026-10-05', AttendanceStatus::Absent);

    $reportExport = ReportExport::factory()->forSchool($school)->create([
        'type' => ReportType::ReportCard,
        'term_id' => $schoolClass->term_id,
        'section_id' => $schoolClass->section_id,
        'school_class_id' => null,
    ]);

    $this->mock(ReportPdfRenderer::class)
        ->shouldReceive('render')
        ->once()
        ->withArgs(function (string $view, array $data) use ($transferred, $schoolClass): bool {
            $card = collect($data['cards'])->sole();

            return $card['student']->is($transferred)
                && $card['section']->id === $schoolClass->section_id
                && array_column($card['subjects'], 'code') === [$schoolClass->subject->code]
                && $card['attendance']['present'] === 1
                && $card['attendance']['absent'] === 0;
        })
        ->andReturn('%PDF-1.7');

    GenerateReportExportJob::dispatchSync($reportExport->id, $school->id);

    expect(reportExportsFor($school)->sole()->status)->toBe(ReportExportStatus::Completed)
        ->and($neverEnrolled->section_id)->toBe($schoolClass->section_id);
});

it('still opens the reports page after a school year is archived', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    SchoolYear::query()->withoutGlobalScope(SchoolScope::class)->where('school_id', $school->id)->get()->each->delete();

    $this->actingAs($admin)->get('/reports')->assertOk();
});
