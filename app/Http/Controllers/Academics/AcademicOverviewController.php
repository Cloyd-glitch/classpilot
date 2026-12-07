<?php

namespace App\Http\Controllers\Academics;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AcademicOverviewController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', SchoolYear::class);

        $schoolYears = SchoolYear::query()
            ->with('terms')
            ->orderByDesc('is_current')
            ->orderByDesc('starts_on')
            ->get();

        $terms = Term::query()
            ->with('schoolYear')
            ->orderByDesc('is_current')
            ->orderBy('sequence')
            ->get();

        $gradeLevels = GradeLevel::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $sections = Section::query()
            ->with(['schoolYear', 'gradeLevel', 'adviser'])
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->orderBy('code')
            ->get();

        $staffTeachers = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value])
            ->orderBy('name')
            ->get();

        return view('academics.index', [
            'schoolYears' => $schoolYears,
            'terms' => $terms,
            'gradeLevels' => $gradeLevels,
            'sections' => $sections,
            'subjects' => $subjects,
            'staffTeachers' => $staffTeachers,
        ]);
    }
}
