<?php

use App\Actions\Grades\SaveAssessmentScoresAction;
use App\Enums\EnrollmentStatus;
use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TermGradeFormula;
use App\Models\User;
use App\Services\Grades\TermGradeCalculator;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public int $schoolClassId;

    public string $categoryName = '';

    public string $categoryWeight = '25';

    public string $categoryDropLowest = '0';

    public string $assessmentTitle = '';

    public string $assessmentCategoryId = '';

    public string $assessmentMaxPoints = '100';

    public string $assessmentDueDate = '';

    public string $computationMode = 'weighted_categories';

    public string $missingScorePolicy = 'exclude';

    public int $roundPrecision = 2;

    /** @var array<int, array<int, array{points_earned: string, is_excused: bool}>> */
    public array $scoreMatrix = [];

    public ?string $savedMessage = null;

    public function boot(): void
    {
        $context = app(TenantContext::class);

        if ($context->hasSchool()) {
            return;
        }

        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null || ! $user->is_active || $user->isSuperAdmin() || $user->school_id === null) {
            return;
        }

        $school = School::query()->find($user->school_id);

        if ($school !== null && $school->is_active) {
            $context->set($school);
        }
    }

    public function mount(SchoolClass $schoolClass): void
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $this->schoolClassId = $schoolClass->id;
        $this->syncFormulaState();
        $this->loadScoreMatrix();
    }

    public function syncFormulaState(): void
    {
        $formula = app(TermGradeCalculator::class)->resolveFormula($this->schoolClass);
        $this->computationMode = $formula->computation_mode->value;
        $this->missingScorePolicy = $formula->missing_score_policy->value;
        $this->roundPrecision = $formula->round_precision;
    }

    public function loadScoreMatrix(): void
    {
        $enrollments = $this->enrolledStudents;
        $assessments = $this->assessments;

        $existingScores = AssessmentScore::query()
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->get()
            ->groupBy('assessment_id')
            ->map(fn (Collection $rows): Collection => $rows->keyBy('student_id'));

        $matrix = [];

        foreach ($assessments as $assessment) {
            $assessmentScores = $existingScores->get($assessment->id, collect());

            foreach ($enrollments as $enrollment) {
                $score = $assessmentScores->get($enrollment->student_id);
                $matrix[$assessment->id][$enrollment->student_id] = [
                    'points_earned' => $score?->points_earned !== null ? (string) $score->points_earned : '',
                    'is_excused' => (bool) ($score?->is_excused ?? false),
                ];
            }
        }

        $this->scoreMatrix = $matrix;

        if ($this->assessmentCategoryId === '' && $this->categories->isNotEmpty()) {
            $this->assessmentCategoryId = (string) $this->categories->first()->id;
        }
    }

    public function addCategory(): void
    {
        Gate::authorize('manageGradebook', $this->schoolClass);

        $validated = $this->validate([
            'categoryName' => ['required', 'string', 'max:80'],
            'categoryWeight' => ['required', 'numeric', 'min:0', 'max:100'],
            'categoryDropLowest' => ['required', 'integer', 'min:0', 'max:5'],
        ]);

        $currentWeightSum = (float) AssessmentCategory::query()
            ->where('school_class_id', $this->schoolClassId)
            ->sum('weight');

        if (($currentWeightSum + (float) $validated['categoryWeight']) > 100.001) {
            $this->addError('categoryWeight', 'Total category weight across the class cannot exceed 100%.');

            return;
        }

        $category = AssessmentCategory::query()->create([
            'school_id' => $this->schoolClass->school_id,
            'school_class_id' => $this->schoolClassId,
            'name' => trim($validated['categoryName']),
            'weight' => round((float) $validated['categoryWeight'], 2),
            'drop_lowest' => (int) $validated['categoryDropLowest'],
            'sort_order' => $this->categories->count() + 1,
        ]);

        $this->reset(['categoryName', 'categoryWeight', 'categoryDropLowest']);
        $this->categoryWeight = '25';
        $this->categoryDropLowest = '0';
        $this->assessmentCategoryId = (string) $category->id;
        $this->savedMessage = "Category '{$category->name}' added.";
        unset($this->categories, $this->computedGrades);
    }

    public function deleteCategory(int $categoryId): void
    {
        $category = AssessmentCategory::query()->findOrFail($categoryId);
        Gate::authorize('manage', $category);

        DB::transaction(function () use ($category): void {
            Assessment::query()->where('assessment_category_id', $category->id)->get()->each->delete();
            $category->delete();
        });

        $this->savedMessage = 'Assessment category archived.';
        unset($this->categories, $this->assessments, $this->computedGrades);
        $this->loadScoreMatrix();
    }

    public function addAssessment(): void
    {
        Gate::authorize('manageGradebook', $this->schoolClass);

        $validated = $this->validate([
            'assessmentTitle' => ['required', 'string', 'max:120'],
            'assessmentCategoryId' => [
                'required',
                'integer',
                Rule::exists('assessment_categories', 'id')
                    ->where('school_class_id', $this->schoolClassId)
                    ->whereNull('deleted_at'),
            ],
            'assessmentMaxPoints' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'assessmentDueDate' => ['nullable', 'date'],
        ]);

        $assessment = Assessment::query()->create([
            'school_id' => $this->schoolClass->school_id,
            'school_class_id' => $this->schoolClassId,
            'assessment_category_id' => (int) $validated['assessmentCategoryId'],
            'title' => trim($validated['assessmentTitle']),
            'max_points' => round((float) $validated['assessmentMaxPoints'], 2),
            'due_date' => $validated['assessmentDueDate'] ?: null,
            'is_published' => true,
        ]);

        $this->reset(['assessmentTitle', 'assessmentDueDate']);
        $this->assessmentMaxPoints = '100';
        $this->savedMessage = "Assessment '{$assessment->title}' created.";
        unset($this->assessments, $this->computedGrades);
        $this->loadScoreMatrix();
    }

    public function deleteAssessment(int $assessmentId): void
    {
        $assessment = Assessment::query()->findOrFail($assessmentId);
        Gate::authorize('manage', $assessment);

        $assessment->delete();
        unset($this->scoreMatrix[$assessmentId]);
        $this->savedMessage = 'Assessment archived.';
        unset($this->assessments, $this->computedGrades);
    }

    public function saveFormula(): void
    {
        Gate::authorize('manageGradebook', $this->schoolClass);

        $this->validate([
            'computationMode' => ['required', 'string', Rule::in(GradeComputationMode::values())],
            'missingScorePolicy' => ['required', 'string', Rule::in(MissingScorePolicy::values())],
            'roundPrecision' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        $schoolDefault = TermGradeFormula::query()
            ->whereNull('school_class_id')
            ->where('is_active', true)
            ->first();

        $formula = TermGradeFormula::query()->firstOrNew([
            'school_id' => $this->schoolClass->school_id,
            'school_class_id' => $this->schoolClassId,
        ]);

        $formula->fill([
            'name' => $this->schoolClass->subject->code.' Formula',
            'computation_mode' => $this->computationMode,
            'missing_score_policy' => $this->missingScorePolicy,
            'round_precision' => $this->roundPrecision,
            'letter_scale' => $formula->letter_scale ?? $schoolDefault?->letter_scale ?? TermGradeFormula::DEFAULT_LETTER_SCALE,
            'is_active' => true,
        ]);
        $formula->save();

        $this->savedMessage = 'Class grading formula saved.';
        unset($this->computedGrades, $this->hasClassOverride);
    }

    public function resetFormulaToDefault(): void
    {
        Gate::authorize('manageGradebook', $this->schoolClass);

        TermGradeFormula::query()
            ->where('school_class_id', $this->schoolClassId)
            ->get()
            ->each->delete();

        $this->syncFormulaState();
        $this->savedMessage = 'Reverted to school default grading formula.';
        unset($this->computedGrades, $this->hasClassOverride);
    }

    public function saveScores(SaveAssessmentScoresAction $action): void
    {
        Gate::authorize('manageGradebook', $this->schoolClass);

        /** @var User $actor */
        $actor = auth()->user();

        $savedCount = $action->execute($this->schoolClass, $actor, $this->scoreMatrix);

        $this->savedMessage = "Saved {$savedCount} score entry(s) and updated term grades.";
        unset($this->computedGrades);
    }

    #[Computed]
    public function schoolClass(): SchoolClass
    {
        return SchoolClass::query()->with('subject')->findOrFail($this->schoolClassId);
    }

    #[Computed]
    public function hasClassOverride(): bool
    {
        return TermGradeFormula::query()
            ->where('school_class_id', $this->schoolClassId)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @return Collection<int, AssessmentCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return $this->schoolClass->assessmentCategories()->get();
    }

    /**
     * @return Collection<int, Assessment>
     */
    #[Computed]
    public function assessments(): Collection
    {
        return $this->schoolClass->assessments()->with('category')->get();
    }

    /**
     * @return Collection<int, Enrollment>
     */
    #[Computed]
    public function enrolledStudents(): Collection
    {
        return Enrollment::query()
            ->with('student')
            ->where('school_class_id', $this->schoolClassId)
            ->where('status', EnrollmentStatus::Enrolled)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function computedGrades(): Collection
    {
        return app(TermGradeCalculator::class)->calculateForClass($this->schoolClass);
    }
};
?>

<div class="space-y-6">
    @if ($savedMessage)
        <div role="status" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]">
            {{ $savedMessage }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger)]">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Categories & Weights --}}
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            @php($weightTotal = round((float) $this->categories->sum('weight'), 2))
            <div class="px-5 py-3.5 border-b border-[var(--cp-border)] flex items-center justify-between">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Assessment Categories</h2>
                <span class="text-xs font-medium px-2 py-0.5 rounded-[var(--cp-radius-sm)] {{ $weightTotal == 100.0 ? 'bg-[var(--cp-success-soft)] text-[var(--cp-success)]' : 'bg-[var(--cp-warning-soft)] text-[var(--cp-warning)]' }}">
                    Total Weight: {{ $weightTotal }}% / 100%
                </span>
            </div>

            <form wire:submit="addCategory" class="p-4 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                <div class="sm:col-span-5">
                    <label for="cat_name" class="block text-xs font-medium text-[var(--cp-text)]">Name</label>
                    <input id="cat_name" type="text" wire:model="categoryName" required placeholder="Quizzes" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label for="cat_weight" class="block text-xs font-medium text-[var(--cp-text)]">Weight (%)</label>
                    <input id="cat_weight" type="number" step="0.01" min="0" max="100" wire:model="categoryWeight" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="cat_drop" class="block text-xs font-medium text-[var(--cp-text)]">Drop Low</label>
                    <input id="cat_drop" type="number" min="0" max="5" wire:model="categoryDropLowest" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Add
                    </button>
                </div>
            </form>

            <div class="divide-y divide-[var(--cp-border)] text-sm">
                @forelse ($this->categories as $category)
                    <div class="px-4 py-2 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-medium text-[var(--cp-text)]">{{ $category->name }}</span>
                            <span class="ml-2 text-xs text-[var(--cp-text-muted)]">{{ $category->weight }}%</span>
                            @if ($category->drop_lowest > 0)
                                <span class="ml-1 text-xs text-[var(--cp-text-muted)]">(drop lowest {{ $category->drop_lowest }})</span>
                            @endif
                        </div>
                        <button type="button" wire:click="deleteCategory({{ $category->id }})" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                            Archive
                        </button>
                    </div>
                @empty
                    <div class="px-4 py-4 text-center text-xs text-[var(--cp-text-muted)]">Add at least one category before creating assessments.</div>
                @endforelse
            </div>
        </section>

        {{-- Term Formula Config --}}
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[var(--cp-border)] flex items-center justify-between">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Term-Grade Formula</h2>
                <span class="text-xs text-[var(--cp-text-muted)]">
                    {{ $this->hasClassOverride ? 'Class Override Active' : 'Using School Default' }}
                </span>
            </div>

            <form wire:submit="saveFormula" class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label for="f_mode" class="block text-xs font-medium text-[var(--cp-text)]">Computation Mode</label>
                    <select id="f_mode" wire:model="computationMode" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        @foreach (\App\Enums\GradeComputationMode::cases() as $mode)
                            <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-5">
                    <label for="f_missing" class="block text-xs font-medium text-[var(--cp-text)]">Missing Scores</label>
                    <select id="f_missing" wire:model="missingScorePolicy" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        @foreach (\App\Enums\MissingScorePolicy::cases() as $policy)
                            <option value="{{ $policy->value }}">{{ $policy->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="f_round" class="block text-xs font-medium text-[var(--cp-text)]">Decimals</label>
                    <input id="f_round" type="number" min="0" max="4" wire:model="roundPrecision" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-12 flex flex-wrap items-center gap-2 pt-1">
                    <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Save Class Formula
                    </button>
                    @if ($this->hasClassOverride)
                        <button type="button" wire:click="resetFormulaToDefault" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                            Use School Default
                        </button>
                    @endif
                </div>
            </form>
        </section>
    </div>

    {{-- Create Assessment --}}
    @if ($this->categories->isNotEmpty())
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
            <h2 class="text-sm font-semibold text-[var(--cp-text)]">Add Assessment</h2>
            <form wire:submit="addAssessment" class="mt-3 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label for="assess_title" class="block text-xs font-medium text-[var(--cp-text)]">Title</label>
                    <input id="assess_title" type="text" wire:model="assessmentTitle" required placeholder="Quiz 1: Fractions" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label for="assess_cat" class="block text-xs font-medium text-[var(--cp-text)]">Category</label>
                    <select id="assess_cat" wire:model="assessmentCategoryId" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->weight }}%)</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="assess_max" class="block text-xs font-medium text-[var(--cp-text)]">Max Points</label>
                    <input id="assess_max" type="number" step="0.01" min="0.01" wire:model="assessmentMaxPoints" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="assess_due" class="block text-xs font-medium text-[var(--cp-text)]">Due Date</label>
                    <input id="assess_due" type="date" wire:model="assessmentDueDate" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Add
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Gradebook Score Grid --}}
    <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[var(--cp-border)] flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Score Entry &amp; Term Grades</h2>
                <p class="text-xs text-[var(--cp-text-muted)]">Enter points earned or toggle Excused (Ex). Leave blank for ungraded.</p>
            </div>
            @if ($this->assessments->isNotEmpty() && $this->enrolledStudents->isNotEmpty())
                <button type="button" wire:click="saveScores" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Save Scores
                </button>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                    <tr>
                        <th class="px-4 py-2.5 font-medium sticky left-0 bg-[var(--cp-surface-muted)]">Student</th>
                        @foreach ($this->assessments as $assessment)
                            <th class="px-3 py-2.5 font-medium min-w-36">
                                <div class="flex items-start justify-between gap-1">
                                    <div>
                                        <div class="text-[var(--cp-text)] normal-case font-semibold">{{ $assessment->title }}</div>
                                        <div class="text-[11px] text-[var(--cp-text-muted)] normal-case">
                                            {{ $assessment->category->name }} &middot; /{{ $assessment->max_points }}
                                        </div>
                                    </div>
                                    <button type="button" wire:click="deleteAssessment({{ $assessment->id }})" title="Archive assessment" class="text-[11px] text-[var(--cp-danger)] hover:underline cursor-pointer">
                                        ×
                                    </button>
                                </div>
                            </th>
                        @endforeach
                        <th class="px-4 py-2.5 font-medium text-right">Term Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--cp-border)]">
                    @forelse ($this->enrolledStudents as $enrollment)
                        @php($student = $enrollment->student)
                        @php($grade = $this->computedGrades->get($student->id, ['percentage' => null, 'letter_grade' => null]))
                        <tr>
                            <td class="px-4 py-2 sticky left-0 bg-[var(--cp-surface)]">
                                <div class="font-medium text-[var(--cp-text)]">{{ $student->last_name }}, {{ $student->first_name }}</div>
                                <div class="font-mono text-xs text-[var(--cp-text-muted)]">{{ $student->student_number }}</div>
                            </td>
                            @foreach ($this->assessments as $assessment)
                                @php($isExcused = (bool) ($scoreMatrix[$assessment->id][$student->id]['is_excused'] ?? false))
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $assessment->max_points }}"
                                            wire:model="scoreMatrix.{{ $assessment->id }}.{{ $student->id }}.points_earned"
                                            aria-label="{{ $assessment->title }} score for {{ $student->fullName() }}"
                                            @disabled($isExcused)
                                            placeholder="—"
                                            class="w-20 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-sm disabled:opacity-50"
                                        >
                                        <label class="inline-flex items-center gap-1 text-xs text-[var(--cp-text-muted)] cursor-pointer" title="Excuse from assessment">
                                            <input
                                                type="checkbox"
                                                wire:model.live="scoreMatrix.{{ $assessment->id }}.{{ $student->id }}.is_excused"
                                                class="h-3.5 w-3.5 rounded border-[var(--cp-border)]"
                                            >
                                            <span>Ex</span>
                                        </label>
                                    </div>
                                </td>
                            @endforeach
                            <td class="px-4 py-2 text-right font-semibold whitespace-nowrap">
                                @if ($grade['percentage'] !== null)
                                    <span>{{ number_format($grade['percentage'], $roundPrecision) }}%</span>
                                    <span class="ml-1 inline-flex px-2 py-0.5 text-xs rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                                        {{ $grade['letter_grade'] }}
                                    </span>
                                @else
                                    <span class="text-[var(--cp-text-muted)]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->assessments->count() + 2 }}" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                Enroll active students in this class to enter scores.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
