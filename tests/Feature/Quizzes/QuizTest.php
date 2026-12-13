<?php

use App\Enums\QuizQuestionType;
use App\Enums\QuizStatus;
use App\Jobs\GenerateQuizJob;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AI\TextCompletionClient;
use App\Services\Quizzes\QuizGeneratorService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function fakeQuizAiClient(string $response): TextCompletionClient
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

function quizAiResponse(): string
{
    return json_encode([
        [
            'type' => 'multiple_choice',
            'question' => 'What is 2 + 2?',
            'options' => ['3', '4', '5', '6'],
            'answer' => 'B',
            'explanation' => 'Basic addition.',
        ],
        [
            'type' => 'true_false',
            'question' => 'The sky is blue.',
            'answer' => 'True',
        ],
        [
            'type' => 'short_answer',
            'question' => 'Name the capital of France.',
            'answer' => 'Paris',
        ],
    ]);
}

it('lets the class teacher open the quiz generator page', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->get("/classes/{$schoolClass->id}/quizzes")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quizzes/Index')
            ->where('schoolClass.id', $schoolClass->id));
});

it('forbids teachers who do not teach the class', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $otherTeacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($otherTeacher)
        ->get("/classes/{$schoolClass->id}/quizzes")
        ->assertForbidden();
});

it('lets admins generate quizzes for any class in their school', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();

    Queue::fake();

    $this->actingAs($admin)
        ->post("/classes/{$schoolClass->id}/quizzes", [
            'title' => 'Algebra Quiz',
            'topic' => 'Linear equations',
            'question_count' => 5,
            'types' => [QuizQuestionType::MultipleChoice->value],
        ])
        ->assertRedirect();

    $quiz = Quiz::query()->where('school_class_id', $schoolClass->id)->sole();

    expect($quiz->status)->toBe(QuizStatus::Pending)
        ->and($quiz->question_types)->toBe([QuizQuestionType::MultipleChoice->value])
        ->and($quiz->question_count)->toBe(5);

    Queue::assertPushed(GenerateQuizJob::class);
});

it('validates quiz generation input', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/quizzes", [
            'title' => '',
            'question_count' => 0,
            'types' => [],
        ])
        ->assertSessionHasErrors(['title', 'question_count', 'types']);
});

it('shows generated questions with the answer key', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $quiz = Quiz::factory()->forClass($schoolClass)->completed()->create(['question_count' => 1]);

    QuizQuestion::factory()->forQuiz($quiz)->create([
        'prompt' => 'What is 2 + 2?',
        'options' => ['3', '4', '5', '6'],
        'correct_answer' => 'B',
        'sort_order' => 1,
    ]);

    $this->actingAs($teacher)
        ->get("/quizzes/{$quiz->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quizzes/Show')
            ->where('quiz.id', $quiz->id)
            ->where('quiz.questions.0.prompt', 'What is 2 + 2?')
            ->where('quiz.questions.0.correctAnswer', 'B'));
});

it('prints a student sheet without answers plus a separate answer key', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $quiz = Quiz::factory()->forClass($schoolClass)->completed()->create(['question_count' => 1]);

    QuizQuestion::factory()->forQuiz($quiz)->create([
        'prompt' => 'What is 2 + 2?',
        'options' => ['3', '4', '5', '6'],
        'correct_answer' => 'B',
        'sort_order' => 1,
    ]);

    $response = $this->actingAs($teacher)->get("/quizzes/{$quiz->id}/print");

    $response->assertOk()
        ->assertSee('What is 2 + 2?')
        ->assertSee('Answer key')
        ->assertSee('B');
});

it('does not print a quiz that is not ready', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $quiz = Quiz::factory()->forClass($schoolClass)->create();

    $this->actingAs($teacher)->get("/quizzes/{$quiz->id}/print")->assertNotFound();
});

it('deletes a quiz and its questions', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $quiz = Quiz::factory()->forClass($schoolClass)->completed()->create();
    QuizQuestion::factory()->forQuiz($quiz)->count(2)->create();

    $this->actingAs($teacher)->delete("/quizzes/{$quiz->id}")->assertRedirect();

    app(TenantContext::class)->runForSchool($school, function () use ($quiz): void {
        expect(Quiz::query()->whereKey($quiz->id)->exists())->toBeFalse();
        expect(QuizQuestion::query()->where('quiz_id', $quiz->id)->count())->toBe(0);
    });
});

it('generates and stores questions via the queued job', function (): void {
    app()->instance(TextCompletionClient::class, fakeQuizAiClient(quizAiResponse()));

    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $quiz = Quiz::factory()->forClass($schoolClass)->create([
        'question_types' => QuizQuestionType::values(),
        'question_count' => 3,
    ]);

    (new GenerateQuizJob($quiz->id, $school->id))
        ->handle(app(TenantContext::class), app(QuizGeneratorService::class));

    $quiz->refresh();

    expect($quiz->status)->toBe(QuizStatus::Completed)
        ->and($quiz->question_count)->toBe(3);

    $questions = app(TenantContext::class)->runForSchool(
        $school,
        fn () => QuizQuestion::query()->where('quiz_id', $quiz->id)->orderBy('sort_order')->get(),
    );

    expect($questions)->toHaveCount(3)
        ->and($questions[0]->type)->toBe(QuizQuestionType::MultipleChoice)
        ->and($questions[0]->correct_answer)->toBe('B')
        ->and($questions[0]->options)->toHaveCount(4)
        ->and($questions[1]->type)->toBe(QuizQuestionType::TrueFalse)
        ->and($questions[2]->type)->toBe(QuizQuestionType::ShortAnswer)
        ->and($questions->every(fn ($q): bool => $q->school_id === $school->id))->toBeTrue();
});

it('marks the quiz failed when the AI response is unusable', function (): void {
    app()->instance(TextCompletionClient::class, fakeQuizAiClient('not json at all'));

    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $quiz = Quiz::factory()->forClass($schoolClass)->create();

    (new GenerateQuizJob($quiz->id, $school->id))
        ->handle(app(TenantContext::class), app(QuizGeneratorService::class));

    $quiz->refresh();

    expect($quiz->status)->toBe(QuizStatus::Failed)
        ->and($quiz->error_message)->toBe(GenerateQuizJob::FAILURE_MESSAGE);
});

it('fails the quiz when no AI key is configured', function (): void {
    config()->set('ai.anthropic.api_key', null);

    $school = School::factory()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create();
    $quiz = Quiz::factory()->forClass($schoolClass)->create();

    (new GenerateQuizJob($quiz->id, $school->id))
        ->handle(app(TenantContext::class), app(QuizGeneratorService::class));

    expect($quiz->fresh()->status)->toBe(QuizStatus::Failed);
});
