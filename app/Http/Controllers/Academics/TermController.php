<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreTermRequest;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TermController extends Controller
{
    public function store(StoreTermRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            if ($data['is_current']) {
                Term::query()->update(['is_current' => false]);
            }

            Term::query()->create($data);
        });

        return redirect()->route('academics.index')->with('status', 'Term created.');
    }

    public function setCurrent(Term $term): RedirectResponse
    {
        Gate::authorize('update', $term);

        DB::transaction(function () use ($term): void {
            Term::query()->update(['is_current' => false]);
            $term->update(['is_current' => true]);
        });

        return redirect()->route('academics.index')->with('status', "{$term->name} marked as current term.");
    }

    public function destroy(Term $term): RedirectResponse
    {
        Gate::authorize('delete', $term);

        $term->delete();

        return redirect()->route('academics.index')->with('status', 'Term archived.');
    }
}
