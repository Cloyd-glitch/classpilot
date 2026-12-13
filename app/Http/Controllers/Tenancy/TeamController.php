<?php

namespace App\Http\Controllers\Tenancy;

use App\Actions\Tenancy\UpdateSchoolMemberAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\UpdateSchoolMemberRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(TenantContext $tenantContext): Response
    {
        Gate::authorize('viewAny', User::class);

        $members = User::query()
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $pendingInvitations = Invitation::query()
            ->with('invitedBy')
            ->pending()
            ->latest()
            ->get();

        return Inertia::render('tenancy/Team', [
            'schoolName' => $tenantContext->school()->name,
            'members' => $members->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => $member->role->value,
                'roleLabel' => $member->role->label(),
                'isActive' => $member->is_active,
            ])->values()->all(),
            'pendingInvitations' => $pendingInvitations->map(fn (Invitation $invitation): array => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'roleLabel' => $invitation->role->label(),
                'invitedByName' => $invitation->invitedBy?->name,
                'expiresAt' => $invitation->expires_at->toFormattedDateString(),
            ])->values()->all(),
            'invitableRoles' => array_map(static fn (UserRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ], UserRole::invitable()),
        ]);
    }

    public function update(
        UpdateSchoolMemberRequest $request,
        User $member,
        UpdateSchoolMemberAction $action,
    ): RedirectResponse {
        $action->execute(
            member: $member,
            role: UserRole::from($request->string('role')->toString()),
            isActive: $request->boolean('is_active'),
        );

        return redirect()->route('team.index')->with('status', "Updated {$member->name}.");
    }
}
