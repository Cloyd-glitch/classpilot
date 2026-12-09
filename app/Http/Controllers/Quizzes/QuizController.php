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

class QuizController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher']);

        return view('quizzes.index', [
            'schoolClass' => $schoolClass,
            'quizzes' => Quiz::query()
                ->where('school_class_id', $schoolClass->id)
                ->with('createdBy:id,name')
                ->latest()
                ->get(),
            'questionTypes' => QuizQuestionType::cases(),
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

    public function show(Quiz $quiz): View
    {
        Gate::authorize('view', $quiz->schoolClass);

        $quiz->load(['schoolClass.subject', 'schoolClass.section.gradeLevel', 'questions']);

        return view('quizzes.show', ['quiz' => $quiz]);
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
