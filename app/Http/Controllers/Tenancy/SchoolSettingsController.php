<?php

namespace App\Http\Controllers\Tenancy;

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\UpdateSchoolSettingsRequest;
use App\Models\TermGradeFormula;
use App\Services\TenantContext;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolSettingsController extends Controller
{
    public function edit(TenantContext $tenantContext): Response
    {
        $school = $tenantContext->school();
        Gate::authorize('viewSettings', $school);

        $formula = TermGradeFormula::query()
            ->whereNull('school_class_id')
            ->where('is_active', true)
            ->first() ?? TermGradeFormula::defaultInstance($school->id);

        return Inertia::render('tenancy/Settings', [
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'slugDisplay' => $school->slug.'.'.config('app.domain'),
                'timezone' => $school->timezone,
            ],
            'timezones' => DateTimeZone::listIdentifiers(),
            'formula' => [
                'name' => $formula->name,
                'computationMode' => $formula->computation_mode->value,
                'computationModeOptions' => array_map(static fn (GradeComputationMode $mode): array => [
                    'value' => $mode->value,
                    'label' => $mode->label(),
                ], GradeComputationMode::cases()),
                'missingScorePolicy' => $formula->missing_score_policy->value,
                'missingScorePolicyOptions' => array_map(static fn (MissingScorePolicy $policy): array => [
                    'value' => $policy->value,
                    'label' => $policy->label(),
                ], MissingScorePolicy::cases()),
                'roundPrecision' => $formula->round_precision,
            ],
        ]);
    }

    public function update(UpdateSchoolSettingsRequest $request, TenantContext $tenantContext): RedirectResponse
    {
        $school = $tenantContext->school();

        $school->update($request->validated());

        return redirect()->route('settings.school.edit')->with('status', 'School settings saved.');
    }
}
