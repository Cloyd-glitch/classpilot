<?php

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AI\TextCompletionClient;
use Inertia\Testing\AssertableInertia as Assert;

function fakeEssayReviewClient(string $response): TextCompletionClient
{
    return new class($response) implements TextCompletionClient
    {
        public function __construct(private readonly string $response) {}

        public function generate(string $systemPrompt, string $userPrompt): string
        {
            return $this->response;
        }
    };
}

function essayReviewResponse(): string
{
    return json_encode([
        'overall_score' => 4.2,
        'summary' => 'A well-organized essay with a clear argument.',
        'strengths' => ['Strong topic sentences', 'Good use of evidence'],
        'improvements' => ['Add a stronger conclusion', 'Vary sentence length'],
        'dimensions' => [
            'grammar_mechanics' => ['score' => 4, 'comment' => 'Few errors; commas used well.'],
            'organization_structure' => ['score' => 5, 'comment' => 'Clear intro-body-conclusion flow.'],
            'ideas_evidence' => ['score' => 4, 'comment' => 'Claims are supported by examples.'],
            'voice_style' => ['score' => 3.5, 'comment' => 'Voice is consistent but plain.'],
        ],
    ]);
}

it('lets the class teacher open the essay review page', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/essay-review")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('essays/Create')
            ->where('schoolClass.id', $schoolClass->id));
});

it('forbids teachers who do not teach the class', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $otherTeacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $essay = str_repeat('This is a well written student essay. ', 5);

    $this->actingAs($otherTeacher)
        ->get("/classes/{$schoolClass->id}/essay-review")
        ->assertForbidden();

    $this->actingAs($otherTeacher)
        ->post("/classes/{$schoolClass->id}/essay-review", ['essay_text' => $essay])
        ->assertForbidden();
});

it('lets admins review essays for any class in their school', function (): void {
    app()->instance(TextCompletionClient::class, fakeEssayReviewClient(essayReviewResponse()));

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    $essay = str_repeat('This is a well written student essay. ', 5);

    $response = $this->actingAs($admin)
        ->post("/classes/{$schoolClass->id}/essay-review", [
            'essay_text' => $essay,
            'focus' => 'Weight argument strength heavily.',
        ])
        ->assertRedirect("/classes/{$schoolClass->id}/essay-review/result");

    $response->assertSessionHas('essay_review');

    $this->actingAs($admin)
        ->get("/classes/{$schoolClass->id}/essay-review/result")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('essays/Review')
            ->where('schoolClass.id', $schoolClass->id)
            ->where('focus', 'Weight argument strength heavily.')
            ->where('review.overall_score', 4.2)
            ->where('review.summary', 'A well-organized essay with a clear argument.')
            ->where('review.dimensions.0.label', 'Grammar & Mechanics'));
});

it('validates the essay input', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/essay-review", [
            'essay_text' => 'too short',
        ])
        ->assertSessionHasErrors(['essay_text']);
});

it('redirects back with an error when the AI response is unusable', function (): void {
    app()->instance(TextCompletionClient::class, fakeEssayReviewClient('not json at all'));

    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $essay = str_repeat('This is a well written student essay. ', 5);

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/essay-review", ['essay_text' => $essay])
        ->assertRedirect()
        ->assertSessionHasErrors(['review']);
});

it('redirects the result page back to the form without a stored review', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/essay-review/result")
        ->assertRedirect("/classes/{$schoolClass->id}/essay-review");
});

it('hides the essay review page from other schools', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create();

    $classA = SchoolClass::factory()->forSchool($schoolA)->create(['teacher_id' => $teacherA->id]);
    $classB = SchoolClass::factory()->forSchool($schoolB)->create(['teacher_id' => $teacherB->id]);

    $essay = str_repeat('This is a well written student essay. ', 5);

    $this->actingAs($teacherB)
        ->get("/classes/{$classA->id}/essay-review")
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->post("/classes/{$classA->id}/essay-review", ['essay_text' => $essay])
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->get("/classes/{$classB->id}/essay-review")
        ->assertOk();
});
