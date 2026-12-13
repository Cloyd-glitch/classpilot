<?php

use App\Enums\GuardianRelationship;
use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Jobs\GenerateReportExportJob;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Scopes\SchoolScope;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function linkGuardian(Student $student, User $parentUser): Guardian
{
    $guardian = Guardian::factory()->create(['school_id' => $student->school_id, 'user_id' => $parentUser->id]);
    $student->guardians()->attach($guardian->id, [
        'school_id' => $student->school_id,
        'relationship' => GuardianRelationship::Mother->value,
        'is_primary' => true,
    ]);

    return $guardian;
}

function completedExport(ReportExport $reportExport): ReportExport
{
    Storage::disk('local')->put($reportExport->storage_path, '%PDF-1.7');

    return $reportExport;
}

beforeEach(function (): void {
    Storage::fake('local');
});

it('never exposes report exports across tenants', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();
    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $adminB = User::factory()->forSchool($schoolB)->schoolAdmin()->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create();
    $studentB = Student::factory()->forSchool($schoolB)->create();

    $exportB = completedExport(
        ReportExport::factory()->forSchool($schoolB, $adminB)->completed()->create(['title' => 'School B confidential']),
    );

    $this->actingAs($adminA)->get(route('reports.download', $exportB))->assertNotFound();
    $this->actingAs($adminA)->delete(route('reports.destroy', $exportB))->assertNotFound();
    $this->actingAs($adminA)->get('/reports')->assertOk()->assertDontSee('School B confidential');

    expect($adminA->can('view', $exportB))->toBeFalse();

    $this->actingAs($adminA)
        ->post('/reports', ['type' => ReportType::AttendanceSummary->value, 'school_class_id' => $classB->id])
        ->assertSessionHasErrors('school_class_id');

    $this->actingAs($adminA)
        ->post('/reports', [
            'type' => ReportType::ReportCard->value,
            'term_id' => $classB->term_id,
            'section_id' => $classB->section_id,
            'student_id' => $studentB->id,
        ])
        ->assertSessionHasErrors(['term_id', 'section_id', 'student_id']);

    expect(ReportExport::query()->withoutGlobalScope(SchoolScope::class)->count())->toBe(1);
    Storage::disk('local')->assertExists($exportB->storage_path);
});

it('does not generate an export when the job carries a different school id', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();
    $exportB = ReportExport::factory()->forSchool($schoolB)->create();

    GenerateReportExportJob::dispatchSync($exportB->id, $schoolA->id);

    $exportB = ReportExport::query()->withoutGlobalScope(SchoolScope::class)->findOrFail($exportB->id);

    expect($exportB->status)->toBe(ReportExportStatus::Pending)
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('hides exports requested by other teachers in the same school', function (): void {
    $school = School::factory()->create();
    $owner = User::factory()->forSchool($school)->teacher()->create();
    $colleague = User::factory()->forSchool($school)->teacher()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $owner->id]);

    $reportExport = completedExport(
        ReportExport::factory()->forSchool($school, $owner)->attendanceSummaryFor($schoolClass)->completed()->create(['title' => 'Owner only summary']),
    );

    $this->actingAs($colleague)->get(route('reports.download', $reportExport))->assertForbidden();
    $this->actingAs($colleague)->delete(route('reports.destroy', $reportExport))->assertForbidden();
    $this->actingAs($colleague)->get('/reports')->assertOk()->assertDontSee('Owner only summary');

    $this->actingAs($colleague)
        ->delete(route('reports.destroy', $reportExport))
        ->assertForbidden();

    $this->actingAs($owner)->get(route('reports.download', $reportExport))->assertOk();
    $this->actingAs($admin)->get(route('reports.download', $reportExport))->assertOk();
    $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('Owner only summary');

    SchoolClass::query()->withoutGlobalScope(SchoolScope::class)->whereKey($schoolClass->id)->update(['teacher_id' => $colleague->id]);

    $this->actingAs($owner)->get(route('reports.download', $reportExport))->assertForbidden();
});

it('lets parents and students generate report cards only for their own student', function (): void {
    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    $studentUser = User::factory()->forSchool($school)->student()->create();
    $child = Student::factory()->forSchool($school)->create(['user_id' => $studentUser->id, 'first_name' => 'Mia', 'last_name' => 'Cruz']);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $child->id]);
    $parentUser = User::factory()->forSchool($school)->parent()->create();
    $guardian = linkGuardian($child, $parentUser);

    $otherChild = Student::factory()->forSchool($school)->create();
    $otherParent = User::factory()->forSchool($school)->parent()->create();
    linkGuardian($otherChild, $otherParent);

    $this->actingAs($parentUser)
        ->post('/portal/report-cards', ['student_id' => $otherChild->id, 'term_id' => $schoolClass->term_id])
        ->assertForbidden();

    $this->actingAs($studentUser)
        ->post('/portal/report-cards', ['student_id' => $otherChild->id, 'term_id' => $schoolClass->term_id])
        ->assertForbidden();

    $this->actingAs(User::factory()->forSchool($school)->teacher()->create())
        ->post('/portal/report-cards', ['student_id' => $child->id, 'term_id' => $schoolClass->term_id])
        ->assertForbidden();

    $this->actingAs($parentUser)
        ->post('/portal/report-cards', ['student_id' => $child->id, 'term_id' => $schoolClass->term_id])
        ->assertRedirect(route('portal.index', ['student_id' => $child->id]));

    $reportExport = ReportExport::query()->withoutGlobalScope(SchoolScope::class)->sole();

    expect($reportExport->status)->toBe(ReportExportStatus::Completed)
        ->and($reportExport->student_id)->toBe($child->id)
        ->and($reportExport->type)->toBe(ReportType::ReportCard);

    $this->actingAs($parentUser)
        ->get("/portal?student_id={$child->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Index')
            ->where('reportExports.data.0.isDownloadable', true)
            ->where('reportExports.data.0.downloadUrl', route('reports.download', $reportExport)));

    $this->actingAs($parentUser)->get(route('reports.download', $reportExport))->assertOk();

    // Another family, and even the student, cannot fetch a file requested by this parent.
    $this->actingAs($otherParent)->get(route('reports.download', $reportExport))->assertForbidden();
    $this->actingAs($studentUser)->get(route('reports.download', $reportExport))->assertForbidden();
    $this->actingAs($studentUser)->get('/portal')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Index')
            ->has('reportExports.data', 0));

    $child->guardians()->detach($guardian->id);

    $this->actingAs($parentUser)->get(route('reports.download', $reportExport))->assertForbidden();
});

it('rejects portal report card requests for terms or students of another school', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $parentUser = User::factory()->forSchool($schoolA)->parent()->create();
    $child = Student::factory()->forSchool($schoolA)->create();
    linkGuardian($child, $parentUser);

    $termB = Term::factory()->forSchool($schoolB)->create();
    $studentB = Student::factory()->forSchool($schoolB)->create();
    $termA = Term::factory()->forSchool($schoolA)->create();

    $this->actingAs($parentUser)
        ->post('/portal/report-cards', ['student_id' => $child->id, 'term_id' => $termB->id])
        ->assertSessionHasErrors('term_id');

    $this->actingAs($parentUser)
        ->post('/portal/report-cards', ['student_id' => $studentB->id, 'term_id' => $termA->id])
        ->assertNotFound();

    expect(ReportExport::query()->withoutGlobalScope(SchoolScope::class)->count())->toBe(0);
});
