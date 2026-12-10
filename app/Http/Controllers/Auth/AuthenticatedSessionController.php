<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(TenantContext $tenantContext): Response
    {
        return Inertia::render('auth/Login', [
            'schoolName' => $tenantContext->school()?->name,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(LoginRequest $request, TenantContext $tenantContext): RedirectResponse
    {
        $credentials = [
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
        ];

        if ($tenantContext->hasSchool()) {
            $credentials['school_id'] = $tenantContext->id();
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Contact your school administrator.',
            ]);
        }

        if (! $user->isSuperAdmin() && ($user->school === null || ! $user->school->is_active)) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This school account is currently inactive.',
            ]);
        }

        $request->session()->regenerate();

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('admin.schools.index'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
