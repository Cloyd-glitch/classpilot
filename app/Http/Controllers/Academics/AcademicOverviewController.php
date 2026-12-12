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
use Inertia\Inertia;
use Inertia\Response;

class AcademicOverviewController extends Controller
{
    public function __invoke(): Response
    {
        Gate::authorize('viewAny', SchoolYear::class);

        $schoolYears = SchoolYear::query()
            ->orderByDesc('is_current')
            ->orderByDesc('starts_on')
            ->get();

        $terms = Term::query()
            ->with('schoolYear:id,name')
            ->orderByDesc('is_current')
            ->orderBy('sequence')
            ->get();

        $gradeLevels = GradeLevel::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $sections = Section::query()
            ->with(['schoolYear:id,name', 'gradeLevel:id,name', 'adviser:id,name'])
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->orderBy('code')
            ->get();

        $staffTeachers = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value])
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('academics/Index', [
            'schoolYears' => $schoolYears->map(fn (SchoolYear $year): array => [
                'id' => $year->id,
                'name' => $year->name,
                'startsOn' => $year->starts_on->toDateString(),
                'endsOn' => $year->ends_on->toDateString(),
                'isCurrent' => $year->is_current,
            ])->values(),
            'terms' => $terms->map(fn (Term $term): array => [
                'id' => $term->id,
                'schoolYearId' => $term->school_year_id,
                'schoolYearName' => $term->schoolYear?->name,
                'name' => $term->name,
                'sequence' => $term->sequence,
                'startsOn' => $term->starts_on->toDateString(),
                'endsOn' => $term->ends_on->toDateString(),
                'isCurrent' => $term->is_current,
            ])->values(),
            'gradeLevels' => $gradeLevels->map(fn (GradeLevel $level): array => [
                'id' => $level->id,
                'name' => $level->name,
                'code' => $level->code,
                'sortOrder' => $level->sort_order,
            ])->values(),
            'sections' => $sections->map(fn (Section $section): array => [
                'id' => $section->id,
                'name' => $section->name,
                'schoolYearId' => $section->school_year_id,
                'schoolYearName' => $section->schoolYear?->name,
                'gradeLevelId' => $section->grade_level_id,
                'gradeLevelName' => $section->gradeLevel?->name,
                'adviserId' => $section->adviser_user_id,
                'adviserName' => $section->adviser?->name,
                'capacity' => $section->capacity,
            ])->values(),
            'subjects' => $subjects->map(fn (Subject $subject): array => [
                'id' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
            ])->values(),
            'staffTeachers' => $staffTeachers->map(fn (User $teacher): array => [
                'id' => $teacher->id,
                'name' => $teacher->name,
            ])->values(),
        ]);
    }
}
