<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class GradeLevelPolicy
{
    use AuthorizesSchoolAdminResource;
}
