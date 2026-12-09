<?php

use App\Enums\QuizQuestionType;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

it('hides quizzes and quiz pages from other schools', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $teacherA = User::factory()->forSchool($schoolA)->teacher()->create();
    $teacherB = User::factory()->forSchool($schoolB)->teacher()->create();

    $classA = SchoolClass::factory()->forSchool($schoolA)->create(['teacher_id' => $teacherA->id]);
    $classB = SchoolClass::factory()->forSchool($schoolB)->create(['teacher_id' => $teacherB->id]);

    $quizA = Quiz::factory()->forClass($classA)->completed()->create();
    QuizQuestion::factory()->forQuiz($quizA)->create();

    $this->actingAs($teacherB)
        ->get("/classes/{$classA->id}/quizzes")
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->get("/quizzes/{$quizA->id}")
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->get("/quizzes/{$quizA->id}/print")
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->delete("/quizzes/{$quizA->id}")
        ->assertNotFound();

    Queue::fake();

    $this->actingAs($teacherB)
        ->post("/classes/{$classA->id}/quizzes", [
            'title' => 'Cross-school quiz',
            'question_count' => 3,
            'types' => [QuizQuestionType::MultipleChoice->value],
        ])
        ->assertNotFound();

    $this->actingAs($teacherB)
        ->get("/classes/{$classB->id}/quizzes")
        ->assertOk();
});
