<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolOverviewController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', School::class);

        $schools = School::query()
            ->withCount('users')
            ->latest()
            ->get();

        return view('admin.schools', [
            'schools' => $schools,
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
