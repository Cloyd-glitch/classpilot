<?php

namespace App\Http\Controllers\Grades;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassGradebookController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('manageGradebook', $schoolClass);

        $schoolClass->load(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher']);

        return view('grades.index', [
            'schoolClass' => $schoolClass,
        ]);
    }
}
