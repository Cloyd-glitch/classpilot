<?php

namespace App\Http\Controllers\Tenancy;

use App\Actions\Tenancy\CreateInvitationAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function store(
        StoreInvitationRequest $request,
        CreateInvitationAction $action,
        TenantContext $tenantContext,
    ): RedirectResponse {
        $school = $tenantContext->school();

        /** @var User $actor */
        $actor = $request->user();

        $action->execute(
            school: $school,
            invitedBy: $actor,
            email: $request->string('email')->toString(),
            role: UserRole::from($request->string('role')->toString()),
        );

        return redirect()->route('team.index')->with('status', 'Invitation sent.');
    }

    public function resend(
        Request $request,
        Invitation $invitation,
        CreateInvitationAction $action,
    ): RedirectResponse {
        Gate::authorize('resend', $invitation);

        /** @var User $actor */
        $actor = $request->user();

        $action->resend($invitation, $actor);

        return redirect()->route('team.index')->with('status', "Invitation resent to {$invitation->email}.");
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $email = $invitation->email;
        $invitation->delete();

        return redirect()->route('team.index')->with('status', "Invitation for {$email} revoked.");
    }
}
