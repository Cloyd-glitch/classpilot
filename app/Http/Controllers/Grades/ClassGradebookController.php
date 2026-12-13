<?php

namespace App\Http\Controllers\Grades;

use App\Actions\Grades\SaveAssessmentScoresAction;
use App\Enums\EnrollmentStatus;
use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\TermGradeFormula;
use App\Models\User;
use App\Services\Grades\TermGradeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassGradebookController extends Controller
{
    public function index(SchoolClass $schoolClass): Response
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $schoolClass->load(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher']);

        $categories = $schoolClass->assessmentCategories()->get();
        $assessments = $schoolClass->assessments()->with('category')->get();
        $students = Enrollment::query()
            ->with('student')
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();

        $existingScores = AssessmentScore::query()
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->get()
            ->groupBy('assessment_id')
            ->map(fn ($rows) => $rows->keyBy('student_id'));

        $scoreMatrix = [];
        foreach ($assessments as $assessment) {
            $assessmentScores = $existingScores->get($assessment->id);
            foreach ($students as $enrollment) {
                $score = $assessmentScores?->get($enrollment->student_id);
                $scoreMatrix[$assessment->id][$enrollment->student_id] = [
                    'points_earned' => $score instanceof AssessmentScore && $score->points_earned !== null
                        ? (string) $score->points_earned
                        : '',
                    'is_excused' => $score instanceof AssessmentScore && $score->is_excused,
                ];
            }
        }

        $formula = app(TermGradeCalculator::class)->resolveFormula($schoolClass);
        $computedGrades = app(TermGradeCalculator::class)->calculateForClass($schoolClass);

        return Inertia::render('grades/Index', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'subjectCode' => $schoolClass->subject->code,
                'subjectName' => $schoolClass->subject->name,
                'gradeLevelName' => $schoolClass->section->gradeLevel->name,
                'sectionName' => $schoolClass->section->name,
                'termName' => $schoolClass->term->name,
                'schoolYearName' => $schoolClass->term->schoolYear->name,
                'teacherName' => $schoolClass->teacher->name,
                'room' => $schoolClass->room,
            ],
            'categories' => $categories->map(fn (AssessmentCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'weight' => $category->weight,
                'dropLowest' => $category->drop_lowest,
            ])->values(),
            'weightTotal' => round((float) $categories->sum('weight'), 2),
            'assessments' => $assessments->map(fn (Assessment $assessment): array => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'maxPoints' => $assessment->max_points,
                'dueDate' => $assessment->due_date?->toDateString(),
                'categoryId' => $assessment->assessment_category_id,
                'categoryName' => $assessment->category instanceof AssessmentCategory
                    ? $assessment->category->name
                    : '',
            ])->values(),
            'students' => $students->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->student_id,
                'studentNumber' => $enrollment->student->student_number,
                'studentName' => "{$enrollment->student->last_name}, {$enrollment->student->first_name}",
                'fullName' => $enrollment->student->fullName(),
            ])->values(),
            'scoreMatrix' => $scoreMatrix,
            'computedGrades' => $computedGrades
                ->map(fn (array $grade): array => [
                    'percentage' => $grade['percentage'],
                    'letterGrade' => $grade['letter_grade'],
                ])
                ->all(),
            'formula' => [
                'computationMode' => $formula->computation_mode->value,
                'missingScorePolicy' => $formula->missing_score_policy->value,
                'roundPrecision' => $formula->round_precision,
            ],
            'hasClassOverride' => TermGradeFormula::query()
                ->where('school_class_id', $schoolClass->id)
                ->where('is_active', true)
                ->exists(),
            'computationModes' => array_map(
                static fn (GradeComputationMode $mode): array => [
                    'value' => $mode->value,
                    'label' => $mode->label(),
                ],
                GradeComputationMode::cases(),
            ),
            'missingScorePolicies' => array_map(
                static fn (MissingScorePolicy $policy): array => [
                    'value' => $policy->value,
                    'label' => $policy->label(),
                ],
                MissingScorePolicy::cases(),
            ),
        ]);
    }

    public function storeCategory(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'drop_lowest' => ['required', 'integer', 'min:0', 'max:5'],
        ]);

        $currentWeightSum = (float) AssessmentCategory::query()
            ->where('school_class_id', $schoolClass->id)
            ->sum('weight');

        if (($currentWeightSum + (float) $validated['weight']) > 100.001) {
            return back()->withErrors([
                'weight' => 'Total category weight across the class cannot exceed 100%.',
            ]);
        }

        $category = AssessmentCategory::query()->create([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
            'name' => trim($validated['name']),
            'weight' => round((float) $validated['weight'], 2),
            'drop_lowest' => (int) $validated['drop_lowest'],
            'sort_order' => $schoolClass->assessmentCategories()->count() + 1,
        ]);

        return back()->with('status', "Category '{$category->name}' added.");
    }

    public function destroyCategory(SchoolClass $schoolClass, AssessmentCategory $category): RedirectResponse
    {
        abort_unless($category->school_class_id === $schoolClass->id, 404);
        Gate::authorize('manage', $category);

        DB::transaction(function () use ($category): void {
            Assessment::query()->where('assessment_category_id', $category->id)->get()->each->delete();
            $category->delete();
        });

        return back()->with('status', 'Assessment category archived.');
    }

    public function storeAssessment(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'assessment_category_id' => [
                'required',
                'integer',
                Rule::exists('assessment_categories', 'id')
                    ->where('school_class_id', $schoolClass->id)
                    ->whereNull('deleted_at'),
            ],
            'max_points' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'due_date' => ['nullable', 'date'],
        ]);

        $assessment = Assessment::query()->create([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
            'assessment_category_id' => (int) $validated['assessment_category_id'],
            'title' => trim($validated['title']),
            'max_points' => round((float) $validated['max_points'], 2),
            'due_date' => ($validated['due_date'] ?? null) ?: null,
            'is_published' => true,
        ]);

        return back()->with('status', "Assessment '{$assessment->title}' created.");
    }

    public function destroyAssessment(SchoolClass $schoolClass, Assessment $assessment): RedirectResponse
    {
        abort_unless($assessment->school_class_id === $schoolClass->id, 404);
        Gate::authorize('manage', $assessment);

        $assessment->delete();

        return back()->with('status', 'Assessment archived.');
    }

    public function saveFormula(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $validated = $request->validate([
            'computation_mode' => ['required', 'string', Rule::in(GradeComputationMode::values())],
            'missing_score_policy' => ['required', 'string', Rule::in(MissingScorePolicy::values())],
            'round_precision' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        $schoolDefault = TermGradeFormula::query()
            ->whereNull('school_class_id')
            ->where('is_active', true)
            ->first();

        $schoolLetterScale = $schoolDefault === null ? null : $schoolDefault->letter_scale;

        $formula = TermGradeFormula::query()->firstOrNew([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
        ]);

        $formula->fill([
            'name' => $schoolClass->subject->code.' Formula',
            'computation_mode' => $validated['computation_mode'],
            'missing_score_policy' => $validated['missing_score_policy'],
            'round_precision' => (int) $validated['round_precision'],
            'letter_scale' => $formula->letter_scale ?? $schoolLetterScale ?? TermGradeFormula::DEFAULT_LETTER_SCALE,
            'is_active' => true,
        ]);
        $formula->save();

        return back()->with('status', 'Class grading formula saved.');
    }

    public function resetFormula(SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('manageGradebook', $schoolClass);

        TermGradeFormula::query()
            ->where('school_class_id', $schoolClass->id)
            ->get()
            ->each->delete();

        return back()->with('status', 'Reverted to school default grading formula.');
    }

    public function saveScores(Request $request, SchoolClass $schoolClass, SaveAssessmentScoresAction $action): RedirectResponse
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $validated = $request->validate([
            'score_matrix' => ['required', 'array'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $savedCount = $action->execute(
            $schoolClass,
            $actor,
            $validated['score_matrix'],
        );

        return back()->with('status', "Saved {$savedCount} score entry(s) and updated term grades.");
    }
}
