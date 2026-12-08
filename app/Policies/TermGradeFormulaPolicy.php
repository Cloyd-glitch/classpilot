<?php

namespace App\Policies;

use App\Models\TermGradeFormula;
use App\Models\User;

class TermGradeFormulaPolicy
{
    public function updateSchoolDefault(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function manageForClass(User $user, TermGradeFormula $formula): bool
    {
        if ($user->school_id !== $formula->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $formula->schoolClass !== null
            && $formula->schoolClass->teacher_id === $user->id;
    }
}
