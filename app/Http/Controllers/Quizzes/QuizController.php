<?php

namespace App\Http\Controllers\Quizzes;

use App\Enums\QuizQuestionType;
use App\Enums\QuizStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quizzes\StoreQuizRequest;
use App\Jobs\GenerateQuizJob;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function index(SchoolClass $schoolClass): Response
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher', 'term.schoolYear']);

        return Inertia::render('quizzes/Index', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'subjectCode' => $schoolClass->subject->code,
                'subjectName' => $schoolClass->subject->name,
                'termLabel' => $schoolClass->term->schoolYear->name.' · '.$schoolClass->term->name,
                'sectionLabel' => $schoolClass->section->gradeLevel->name.' — '.$schoolClass->section->name,
                'teacherName' => $schoolClass->teacher->name,
            ],
            'quizzes' => Quiz::query()
                ->where('school_class_id', $schoolClass->id)
                ->with('createdBy:id,name')
                ->latest()
                ->get()
                ->map(fn (Quiz $quiz): array => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'createdByName' => $quiz->createdBy?->name,
                    'status' => $quiz->status->value,
                    'statusLabel' => $quiz->status->label(),
                    'isReady' => $quiz->isReady(),
                    'questionCount' => $quiz->question_count,
                ])->values()->all(),
            'questionTypes' => array_map(static fn (QuizQuestionType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], QuizQuestionType::cases()),
        ]);
    }

    public function store(StoreQuizRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->loadMissing('subject');

        /** @var User $user */
        $user = $request->user();

        $quiz = Quiz::query()->create([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
            'created_by_user_id' => $user->id,
            'title' => $request->string('title')->toString(),
            'topic' => $request->input('topic'),
            'question_types' => $request->input('types'),
            'question_count' => $request->integer('question_count'),
            'status' => QuizStatus::Pending,
        ]);

        GenerateQuizJob::dispatch($quiz->id, $quiz->school_id)->afterCommit();

        return redirect()
            ->route('quizzes.show', $quiz)
            ->with('status', 'Quiz queued. It will be ready shortly.');
    }

    public function show(Quiz $quiz): Response
    {
        Gate::authorize('view', $quiz->schoolClass);

        $quiz->load(['schoolClass.subject', 'schoolClass.section.gradeLevel', 'schoolClass.term.schoolYear', 'questions']);

        return Inertia::render('quizzes/Show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'topic' => $quiz->topic,
                'status' => $quiz->status->value,
                'statusLabel' => $quiz->status->label(),
                'isInProgress' => $quiz->status->isInProgress(),
                'isFailed' => $quiz->status === QuizStatus::Failed,
                'isReady' => $quiz->isReady(),
                'errorMessage' => $quiz->error_message,
                'schoolClassId' => $quiz->schoolClass->id,
                'yearName' => $quiz->schoolClass->term->schoolYear->name ?? null,
                'subjectName' => $quiz->schoolClass->subject->name,
                'sectionName' => $quiz->schoolClass->section->name,
                'questions' => $quiz->questions->map(fn ($question): array => [
                    'id' => $question->id,
                    'prompt' => $question->prompt,
                    'type' => $question->type->value,
                    'typeLabel' => $question->type->label(),
                    'options' => is_array($question->options) ? array_values($question->options) : [],
                    'correctAnswer' => $question->correct_answer,
                    'explanation' => $question->explanation,
                ])->values()->all(),
            ],
        ]);
    }

    public function print(Quiz $quiz): View
    {
        Gate::authorize('view', $quiz->schoolClass);

        abort_unless($quiz->isReady(), 404);

        $quiz->load(['schoolClass.subject', 'schoolClass.section.gradeLevel', 'schoolClass.teacher', 'questions']);

        return view('quizzes.print', ['quiz' => $quiz]);
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('view', $quiz->schoolClass);

        $schoolClass = $quiz->schoolClass;
        $quiz->delete();

        return redirect()
            ->route('classes.quizzes.index', $schoolClass)
            ->with('status', 'Quiz deleted.');
    }
}
