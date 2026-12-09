<?php

namespace App\Http\Controllers\Essays;

use App\Http\Controllers\Controller;
use App\Http\Requests\Essays\ReviewEssayRequest;
use App\Models\SchoolClass;
use App\Services\Essays\EssayReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class EssayReviewController extends Controller
{
    public function create(SchoolClass $schoolClass): View
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->loadMissing(['subject', 'section.gradeLevel', 'teacher']);

        return view('essays.create', ['schoolClass' => $schoolClass]);
    }

    public function store(ReviewEssayRequest $request, SchoolClass $schoolClass, EssayReviewService $reviewer): View|RedirectResponse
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

        return view('essays.review', [
            'schoolClass' => $schoolClass,
            'essayText' => $request->string('essay_text')->toString(),
            'focus' => $request->input('focus'),
            'review' => $review,
        ]);
    }
}
