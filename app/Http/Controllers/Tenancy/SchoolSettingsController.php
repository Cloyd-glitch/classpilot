<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\UpdateSchoolSettingsRequest;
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

        return view('tenancy.settings', [
            'school' => $school,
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
