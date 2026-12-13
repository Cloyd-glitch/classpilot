<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolOverviewController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', School::class);

        $schools = School::query()
            ->withCount('users')
            ->latest()
            ->get();

        return Inertia::render('admin/Schools', [
            'schools' => $schools->map(fn (School $school): array => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'timezone' => $school->timezone,
                'usersCount' => $school->users_count,
                'isActive' => $school->is_active,
            ])->values()->all(),
        ]);
    }

    public function toggleActive(School $school): RedirectResponse
    {
        Gate::authorize('toggleActive', $school);

        $school->update([
            'is_active' => ! $school->is_active,
        ]);

        $stateLabel = $school->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.schools.index')
            ->with('status', "{$school->name} has been {$stateLabel}.");
    }
}
