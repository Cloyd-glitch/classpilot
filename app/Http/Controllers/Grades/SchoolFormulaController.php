<?php

namespace App\Http\Controllers\Grades;

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Http\Controllers\Controller;
use App\Models\TermGradeFormula;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SchoolFormulaController extends Controller
{
    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        Gate::authorize('updateSchoolDefault', TermGradeFormula::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'computation_mode' => ['required', 'string', Rule::in(GradeComputationMode::values())],
            'missing_score_policy' => ['required', 'string', Rule::in(MissingScorePolicy::values())],
            'round_precision' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        $school = $tenantContext->school();

        $formula = TermGradeFormula::query()->firstOrNew([
            'school_id' => $school->id,
            'school_class_id' => null,
        ]);

        $formula->fill([
            ...$validated,
            'letter_scale' => $formula->letter_scale ?? TermGradeFormula::DEFAULT_LETTER_SCALE,
            'is_active' => true,
        ]);
        $formula->save();

        return redirect()->route('settings.school.edit')->with('status', 'Default grading formula updated.');
    }
}
