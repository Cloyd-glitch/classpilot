<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreGradeLevelRequest;
use App\Models\GradeLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GradeLevelController extends Controller
{
    public function store(StoreGradeLevelRequest $request): RedirectResponse
    {
        GradeLevel::query()->create($request->validated());

        return redirect()->route('academics.index')->with('status', 'Grade level created.');
    }

    public function destroy(GradeLevel $gradeLevel): RedirectResponse
    {
        Gate::authorize('delete', $gradeLevel);

        $gradeLevel->delete();

        return redirect()->route('academics.index')->with('status', 'Grade level archived.');
    }
}
