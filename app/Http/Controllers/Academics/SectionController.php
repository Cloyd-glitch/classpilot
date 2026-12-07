<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSectionRequest;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SectionController extends Controller
{
    public function store(StoreSectionRequest $request): RedirectResponse
    {
        Section::query()->create($request->validated());

        return redirect()->route('academics.index')->with('status', 'Section created.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        Gate::authorize('delete', $section);

        $section->delete();

        return redirect()->route('academics.index')->with('status', 'Section archived.');
    }
}
