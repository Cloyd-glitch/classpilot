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
use Inertia\Testing\AssertableInertia as Assert;

it('allows a school admin to build academic structure and schedule classes', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create(['name' => 'Ms. Hopper']);

    $this->actingAs($admin)
        ->get('/academics')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('academics/Index'));

    $this->actingAs($admin)->post('/academics/school-years', [
        'name' => '2026-2027',
        'starts_on' => '2026-08-15',
        'ends_on' => '2027-05-30',
        'is_current' => true,
    ])->assertRedirect('/academics');

    $year = app(TenantContext::class)->runForSchool($school, fn () => SchoolYear::query()->firstOrFail());

    $this->actingAs($admin)->post('/academics/terms', [
        'school_year_id' => $year->id,
        'name' => 'Quarter 1',
        'sequence' => 1,
        'starts_on' => '2026-08-15',
        'ends_on' => '2026-10-25',
        'is_current' => true,
    ])->assertRedirect('/academics');

    $this->actingAs($admin)->post('/academics/grade-levels', [
        'name' => 'Grade 8',
        'code' => 'g8',
        'sort_order' => 8,
    ])->assertRedirect('/academics');

    $term = app(TenantContext::class)->runForSchool($school, fn () => Term::query()->firstOrFail());
    $gradeLevel = app(TenantContext::class)->runForSchool($school, fn () => GradeLevel::query()->firstOrFail());
    expect($gradeLevel->code)->toBe('G8');

    $this->actingAs($admin)->post('/academics/sections', [
        'school_year_id' => $year->id,
        'grade_level_id' => $gradeLevel->id,
        'adviser_user_id' => $teacher->id,
        'name' => 'Section A',
        'capacity' => 30,
    ])->assertRedirect('/academics');

    $this->actingAs($admin)->post('/academics/subjects', [
        'code' => 'cs-8',
        'name' => 'Computer Science 8',
    ])->assertRedirect('/academics');

    $section = app(TenantContext::class)->runForSchool($school, fn () => Section::query()->firstOrFail());
    $subject = app(TenantContext::class)->runForSchool($school, fn () => Subject::query()->firstOrFail());

    $this->actingAs($admin)->post('/classes', [
        'term_id' => $term->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'room' => 'Lab 2',
    ])->assertRedirect();

    app(TenantContext::class)->runForSchool($school, function () use ($teacher): void {
        $class = SchoolClass::query()->firstOrFail();
        expect($class->teacher_id)->toBe($teacher->id)
            ->and($class->room)->toBe('Lab 2');
    });
});

it('rejects scheduling a class when term and section belong to different school years', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $year1 = SchoolYear::factory()->forSchool($school)->create(['name' => '2026-2027']);
    $year2 = SchoolYear::factory()->forSchool($school)->create(['name' => '2027-2028']);
    $term = Term::factory()->forSchoolYear($year1)->create();
    $grade = GradeLevel::factory()->forSchool($school)->create();
    $section = Section::factory()->forSchool($school)->create([
        'school_year_id' => $year2->id,
        'grade_level_id' => $grade->id,
    ]);
    $subject = Subject::factory()->forSchool($school)->create();

    $this->actingAs($admin)
        ->post('/classes', [
            'term_id' => $term->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ])
        ->assertSessionHasErrors('section_id');
});

it('limits teachers to classes assigned to them and forbids non-admin academic setup', function (): void {
    $school = School::factory()->create();
    $teacherA = User::factory()->forSchool($school)->teacher()->create();
    $teacherB = User::factory()->forSchool($school)->teacher()->create();
    $student = User::factory()->forSchool($school)->student()->create();
    $parent = User::factory()->forSchool($school)->parent()->create();

    $subjectA = Subject::factory()->forSchool($school)->create(['name' => 'Biology Alpha']);
    $subjectB = Subject::factory()->forSchool($school)->create(['name' => 'Chemistry Beta']);

    $classA = SchoolClass::factory()->forSchool($school)->create([
        'teacher_id' => $teacherA->id,
        'subject_id' => $subjectA->id,
    ]);
    $classB = SchoolClass::factory()->forSchool($school)->create([
        'teacher_id' => $teacherB->id,
        'subject_id' => $subjectB->id,
    ]);

    // Teacher A sees only Class A on /classes and cannot open Class B
    $this->actingAs($teacherA)
        ->get('/classes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academics/classes/Index')
            ->has('schoolClasses', 1)
            ->where('schoolClasses.0.subjectName', 'Biology Alpha'));

    $this->actingAs($teacherA)
        ->get("/classes/{$classA->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academics/classes/Show')
            ->where('schoolClass.subjectName', 'Biology Alpha'));
    $this->actingAs($teacherA)->get("/classes/{$classB->id}")->assertForbidden();

    // Teacher cannot access admin academic setup or create/delete classes
    $this->actingAs($teacherA)->get('/academics')->assertForbidden();
    $this->actingAs($teacherA)->delete("/classes/{$classA->id}")->assertForbidden();

    // Students and parents cannot access /academics or /classes
    foreach ([$student, $parent] as $portalUser) {
        $this->actingAs($portalUser)->get('/academics')->assertForbidden();
        $this->actingAs($portalUser)->get('/classes')->assertForbidden();
        $this->actingAs($portalUser)->get("/classes/{$classA->id}")->assertForbidden();
    }
});
