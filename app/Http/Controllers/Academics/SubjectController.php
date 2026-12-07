<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSubjectRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SubjectController extends Controller
{
    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        Subject::query()->create([
            ...$request->validated(),
            'is_active' => true,
        ]);

        return redirect()->route('academics.index')->with('status', 'Subject created.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        Gate::authorize('delete', $subject);

        $subject->delete();

        return redirect()->route('academics.index')->with('status', 'Subject archived.');
    }
}
