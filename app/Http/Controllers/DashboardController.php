<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = $request->user();
        $school = $tenantContext->school();

        return view('dashboard', [
            'user' => $user,
            'school' => $school,
            'activeMembersCount' => User::query()->where('is_active', true)->count(),
            'pendingInvitationsCount' => $user->can('viewAny', Invitation::class)
                ? Invitation::query()->pending()->count()
                : 0,
        ]);
    }
}
