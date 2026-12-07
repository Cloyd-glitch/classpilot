<?php

use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\TenantContext;

it('blocks cross-school access on all academic endpoints with 404', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create();

    [$yearB, $termB, $sectionB, $gradeB, $subjectB] = app(TenantContext::class)->runForSchool(
        $schoolB,
        fn (): array => [
            $classB->term->schoolYear,
            $classB->term,
            $classB->section,
            $classB->section->gradeLevel,
            $classB->subject,
        ],
    );

    $this->actingAs($adminA)->patch("/academics/school-years/{$yearB->id}/current")->assertNotFound();
    $this->actingAs($adminA)->delete("/academics/school-years/{$yearB->id}")->assertNotFound();

    $this->actingAs($adminA)->patch("/academics/terms/{$termB->id}/current")->assertNotFound();
    $this->actingAs($adminA)->delete("/academics/terms/{$termB->id}")->assertNotFound();

    $this->actingAs($adminA)->delete("/academics/grade-levels/{$gradeB->id}")->assertNotFound();
    $this->actingAs($adminA)->delete("/academics/sections/{$sectionB->id}")->assertNotFound();
    $this->actingAs($adminA)->delete("/academics/subjects/{$subjectB->id}")->assertNotFound();

    $this->actingAs($adminA)->get("/classes/{$classB->id}")->assertNotFound();
    $this->actingAs($adminA)->delete("/classes/{$classB->id}")->assertNotFound();

    expect($adminA->can('view', $classB))->toBeFalse()
        ->and($adminA->can('delete', $yearB))->toBeFalse()
        ->and($adminA->can('delete', $termB))->toBeFalse()
        ->and($adminA->can('delete', $gradeB))->toBeFalse()
        ->and($adminA->can('delete', $sectionB))->toBeFalse()
        ->and($adminA->can('delete', $subjectB))->toBeFalse();
});

it('rejects forging foreign keys belonging to another school', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $adminA = User::factory()->forSchool($schoolA)->schoolAdmin()->create();
    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $yearA = SchoolYear::factory()->forSchool($schoolA)->create();
    $termA = Term::factory()->forSchoolYear($yearA)->create();
    $gradeA = GradeLevel::factory()->forSchool($schoolA)->create();
    $sectionA = Section::factory()->forSchool($schoolA)->create([
        'school_year_id' => $yearA->id,
        'grade_level_id' => $gradeA->id,
    ]);
    $subjectA = Subject::factory()->forSchool($schoolA)->create();

    $classB = SchoolClass::factory()->forSchool($schoolB)->create();
    [$termB, $sectionB] = app(TenantContext::class)->runForSchool(
        $schoolB,
        fn (): array => [$classB->term, $classB->section],
    );

    // Forged school_year_id on Term
    $this->actingAs($adminA)->post('/academics/terms', [
        'school_year_id' => $termB->school_year_id,
        'name' => 'Cross Term',
        'sequence' => 1,
        'starts_on' => '2026-08-15',
        'ends_on' => '2026-10-15',
    ])->assertSessionHasErrors('school_year_id');

    // Forged school_year_id, grade_level_id, and adviser_user_id on Section
    $this->actingAs($adminA)->post('/academics/sections', [
        'school_year_id' => $sectionB->school_year_id,
        'grade_level_id' => $sectionB->grade_level_id,
        'adviser_user_id' => $classB->teacher_id,
        'name' => 'Cross Section',
    ])->assertSessionHasErrors(['school_year_id', 'grade_level_id', 'adviser_user_id']);

    // Forged term_id, section_id, subject_id, and teacher_id on SchoolClass
    $this->actingAs($adminA)->post('/classes', [
        'term_id' => $classB->term_id,
        'section_id' => $classB->section_id,
        'subject_id' => $classB->subject_id,
        'teacher_id' => $classB->teacher_id,
    ])->assertSessionHasErrors(['term_id', 'section_id', 'subject_id', 'teacher_id']);

    // Partial mix: valid School A term/section/subject with School B teacher
    $this->actingAs($adminA)->post('/classes', [
        'term_id' => $termA->id,
        'section_id' => $sectionA->id,
        'subject_id' => $subjectA->id,
        'teacher_id' => $classB->teacher_id,
    ])->assertSessionHasErrors('teacher_id');
});
