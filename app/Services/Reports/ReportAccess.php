<?php

namespace App\Services\Reports;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

class ReportAccess
{
    /**
     * Admins may summarize attendance for any class; teachers only for classes they teach.
     */
    public function canReportOnClass(User $user, SchoolClass $schoolClass): bool
    {
        if ($user->school_id !== $schoolClass->school_id) {
            return false;
        }

        return $user->isSchoolAdmin()
            || ($user->isTeacher() && $schoolClass->teacher_id === $user->id);
    }

    /**
     * Report cards span every subject, so teachers may only print them for sections they advise.
     */
    public function canReportOnSection(User $user, Section $section): bool
    {
        if ($user->school_id !== $section->school_id) {
            return false;
        }

        return $user->isSchoolAdmin()
            || ($user->isTeacher() && $section->adviser_user_id === $user->id);
    }

    /**
     * Admins, the section adviser, the student and linked guardians may request a student's report card.
     */
    public function canReportOnStudent(User $user, Student $student): bool
    {
        if ($user->school_id !== $student->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $student->section !== null && $student->section->adviser_user_id === $user->id;
        }

        return ($user->isStudent() || $user->isParent()) && $user->can('view', $student);
    }
}
