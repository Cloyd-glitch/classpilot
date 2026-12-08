<?php

namespace App\Policies;

use App\Models\AssessmentCategory;
use App\Models\User;

class AssessmentCategoryPolicy
{
    public function manage(User $user, AssessmentCategory $category): bool
    {
        if ($user->school_id !== $category->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        return $user->isTeacher() && $category->schoolClass?->teacher_id === $user->id;
    }
}
