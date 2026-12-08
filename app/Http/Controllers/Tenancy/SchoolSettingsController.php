<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\UpdateSchoolSettingsRequest;
use App\Models\TermGradeFormula;
use App\Services\TenantContext;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolSettingsController extends Controller
{
    public function edit(TenantContext $tenantContext): View
    {
        $school = $tenantContext->school();
        Gate::authorize('viewSettings', $school);

        $formula = TermGradeFormula::query()
            ->whereNull('school_class_id')
            ->where('is_active', true)
            ->first() ?? TermGradeFormula::defaultInstance($school->id);

        return view('tenancy.settings', [
            'school' => $school,
            'formula' => $formula,
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(UpdateSchoolSettingsRequest $request, TenantContext $tenantContext): RedirectResponse
    {
        $school = $tenantContext->school();

        $school->update($request->validated());

        return redirect()->route('settings.school.edit')->with('status', 'School settings saved.');
    }
}
