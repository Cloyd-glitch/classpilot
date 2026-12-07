<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class SubjectPolicy
{
    use AuthorizesSchoolAdminResource;
}
