<?php

namespace App\Http\Controllers\Academics;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academics\StoreSchoolClassRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SchoolClass::class);

        /** @var User $user */
        $user = $request->user();

        $classesQuery = SchoolClass::query()
            ->with(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher'])
            ->latest();

        if ($user->isTeacher()) {
            $classesQuery->where('teacher_id', $user->id);
        }

        $isAdmin = $user->isSchoolAdmin();

        return view('academics.classes.index', [
            'schoolClasses' => $classesQuery->get(),
            'terms' => $isAdmin ? Term::query()->with('schoolYear')->orderByDesc('is_current')->orderBy('sequence')->get() : collect(),
            'sections' => $isAdmin ? Section::query()->with(['schoolYear', 'gradeLevel'])->orderBy('name')->get() : collect(),
            'subjects' => $isAdmin ? Subject::query()->where('is_active', true)->orderBy('code')->get() : collect(),
            'teachers' => $isAdmin
                ? User::query()->where('is_active', true)->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value])->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::query()->create($request->validated());

        return redirect()->route('classes.show', $schoolClass)->with('status', 'Class created.');
    }

    public function show(SchoolClass $schoolClass): View
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->load([
            'term.schoolYear',
            'section.gradeLevel',
            'subject',
            'teacher',
        ]);

        return view('academics.classes.show', [
            'schoolClass' => $schoolClass,
        ]);
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('delete', $schoolClass);

        $schoolClass->delete();

        return redirect()->route('classes.index')->with('status', 'Class archived.');
    }
}
