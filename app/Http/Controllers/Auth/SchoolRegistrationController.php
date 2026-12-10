<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Tenancy\RegisterSchoolAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterSchoolRequest;
use App\Services\TenantContext;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SchoolRegistrationController extends Controller
{
    public function create(TenantContext $tenantContext): Response
    {
        if ($tenantContext->hasSchool()) {
            abort(404);
        }

        return Inertia::render('auth/RegisterSchool', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function store(RegisterSchoolRequest $request, RegisterSchoolAction $action, TenantContext $tenantContext): RedirectResponse
    {
        if ($tenantContext->hasSchool()) {
            abort(404);
        }

        /** @var array{school_name: string, school_slug: string, timezone: string, name: string, email: string, password: string} $validated */
        $validated = $request->validated();

        $result = $action->execute($validated);

        $result['admin']->sendEmailVerificationNotification();

        Auth::login($result['admin']);
        $request->session()->regenerate();
        $tenantContext->set($result['school']);

        return redirect()->route('dashboard');
    }
}
