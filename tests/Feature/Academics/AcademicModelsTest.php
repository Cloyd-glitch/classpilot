<?php

use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Services\TenantContext;

it('fails closed and scopes all academic models by school', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $classA = SchoolClass::factory()->forSchool($schoolA)->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create();

    app(TenantContext::class)->clear();

    expect(SchoolYear::query()->count())->toBe(0)
        ->and(Term::query()->count())->toBe(0)
        ->and(GradeLevel::query()->count())->toBe(0)
        ->and(Section::query()->count())->toBe(0)
        ->and(Subject::query()->count())->toBe(0)
        ->and(SchoolClass::query()->count())->toBe(0);

    app(TenantContext::class)->runForSchool($schoolA, function () use ($classA, $classB): void {
        expect(SchoolYear::query()->count())->toBe(1)
            ->and(Term::query()->count())->toBe(1)
            ->and(GradeLevel::query()->count())->toBe(1)
            ->and(Section::query()->count())->toBe(1)
            ->and(Subject::query()->count())->toBe(1)
            ->and(SchoolClass::query()->pluck('id')->all())->toBe([$classA->id])
            ->and($classA->term->schoolYear->school_id)->toBe($classA->school_id)
            ->and($classA->section->gradeLevel->school_id)->toBe($classA->school_id)
            ->and($classA->teacher->school_id)->toBe($classA->school_id)
            ->and(SchoolClass::query()->find($classB->id))->toBeNull();
    });
});

it('allows recreating academic records with the same code after soft deletion', function (): void {
    $school = School::factory()->create();

    app(TenantContext::class)->runForSchool($school, function () use ($school): void {
        $subject = Subject::factory()->forSchool($school)->create([
            'code' => 'ENG-101',
            'name' => 'English I',
        ]);

        $subject->delete();

        $recreated = Subject::factory()->forSchool($school)->create([
            'code' => 'ENG-101',
            'name' => 'English I Revised',
        ]);

        expect($recreated->id)->not->toBe($subject->id)
            ->and(Subject::query()->count())->toBe(1);
    });
});
