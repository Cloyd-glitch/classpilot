<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassAttendanceController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('manageAttendance', $schoolClass);

        $schoolClass->load(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher']);

        return view('attendance.index', [
            'schoolClass' => $schoolClass,
        ]);
    }
}
