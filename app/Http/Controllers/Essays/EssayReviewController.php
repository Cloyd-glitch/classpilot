<?php

namespace App\Http\Controllers\Essays;

use App\Http\Controllers\Controller;
use App\Http\Requests\Essays\ReviewEssayRequest;
use App\Models\SchoolClass;
use App\Services\Essays\EssayReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class EssayReviewController extends Controller
{
    public function create(SchoolClass $schoolClass): Response
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher', 'term.schoolYear']);

        return Inertia::render('essays/Create', [
            'schoolClass' => $this->classProps($schoolClass),
        ]);
    }

    public function store(ReviewEssayRequest $request, SchoolClass $schoolClass, EssayReviewService $reviewer): RedirectResponse
    {
        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher']);

        try {
            $review = $reviewer->review(
                $schoolClass,
                $request->string('essay_text')->toString(),
                $request->input('focus'),
            );
        } catch (RuntimeException) {
            return redirect()
                ->route('classes.essay-review.create', $schoolClass)
                ->withInput()
                ->withErrors(['review' => 'The AI review could not be completed. Please try again.']);
        }

        return redirect()
            ->route('classes.essay-review.result', $schoolClass)
            ->with('essay_review', [
                'essay_text' => $request->string('essay_text')->toString(),
                'focus' => $request->input('focus'),
                'review' => $review,
            ]);
    }

    public function result(Request $request, SchoolClass $schoolClass): Response|RedirectResponse
    {
        Gate::authorize('view', $schoolClass);

        /** @var array{essay_text: string, focus: ?string, review: array<string, mixed>}|null $data */
        $data = $request->session()->get('essay_review');

        if ($data === null) {
            return redirect()->route('classes.essay-review.create', $schoolClass);
        }

        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher', 'term.schoolYear']);

        return Inertia::render('essays/Review', [
            'schoolClass' => $this->classProps($schoolClass),
            'essayText' => $data['essay_text'],
            'focus' => $data['focus'],
            'review' => $data['review'],
        ]);
    }

    /**
     * @return array{id: int, subjectCode: string, subjectName: string, termLabel: string, sectionLabel: string, teacherName: string}
     */
    private function classProps(SchoolClass $schoolClass): array
    {
        return [
            'id' => $schoolClass->id,
            'subjectCode' => $schoolClass->subject->code,
            'subjectName' => $schoolClass->subject->name,
            'termLabel' => $schoolClass->term->schoolYear->name.' · '.$schoolClass->term->name,
            'sectionLabel' => $schoolClass->section->gradeLevel->name.' — '.$schoolClass->section->name,
            'teacherName' => $schoolClass->teacher->name,
        ];
    }
}
