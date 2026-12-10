<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Tenancy\AcceptInvitationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\Scopes\SchoolScope;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class InvitationAcceptanceController extends Controller
{
    public function show(string $token, TenantContext $tenantContext): Response
    {
        $invitation = $this->findInvitation($token);

        if ($tenantContext->hasSchool() && ($invitation === null || $invitation->school_id !== $tenantContext->id())) {
            abort(404);
        }

        $isValid = $invitation !== null
            && $invitation->isPending()
            && $invitation->school !== null
            && $invitation->school->is_active;

        return Inertia::render('auth/AcceptInvitation', [
            'token' => $token,
            'invitation' => $invitation === null ? null : [
                'email' => $invitation->email,
                'roleLabel' => $invitation->role->label(),
                'schoolName' => $invitation->school?->name,
            ],
            'isValid' => $isValid,
        ]);
    }

    public function store(
        AcceptInvitationRequest $request,
        string $token,
        AcceptInvitationAction $action,
        TenantContext $tenantContext,
    ): RedirectResponse {
        $invitation = $this->findInvitation($token);

        if ($tenantContext->hasSchool() && ($invitation === null || $invitation->school_id !== $tenantContext->id())) {
            abort(404);
        }

        $user = $action->execute(
            plainToken: $token,
            name: $request->string('name')->toString(),
            password: $request->string('password')->toString(),
        );

        if (Auth::check()) {
            Auth::logout();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function findInvitation(string $token): ?Invitation
    {
        return Invitation::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->with('school')
            ->where('token_hash', hash('sha256', $token))
            ->first();
    }
}
