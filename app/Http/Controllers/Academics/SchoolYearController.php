<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSchoolYearRequest;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SchoolYearController extends Controller
{
    public function store(StoreSchoolYearRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            if ($data['is_current']) {
                SchoolYear::query()->update(['is_current' => false]);
            }

            SchoolYear::query()->create($data);
        });

        return redirect()->route('academics.index')->with('status', 'School year created.');
    }

    public function setCurrent(SchoolYear $schoolYear): RedirectResponse
    {
        Gate::authorize('update', $schoolYear);

        DB::transaction(function () use ($schoolYear): void {
            SchoolYear::query()->update(['is_current' => false]);
            $schoolYear->update(['is_current' => true]);
        });

        return redirect()->route('academics.index')->with('status', "{$schoolYear->name} marked as current school year.");
    }

    public function destroy(SchoolYear $schoolYear): RedirectResponse
    {
        Gate::authorize('delete', $schoolYear);

        $schoolYear->delete();

        return redirect()->route('academics.index')->with('status', 'School year archived.');
    }
}
