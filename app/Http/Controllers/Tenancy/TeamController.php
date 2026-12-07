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
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(TenantContext $tenantContext): View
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

        return view('tenancy.team', [
            'school' => $tenantContext->school(),
            'members' => $members,
            'pendingInvitations' => $pendingInvitations,
            'invitableRoles' => UserRole::invitable(),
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
