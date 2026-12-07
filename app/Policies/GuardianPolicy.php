<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class GuardianPolicy
{
    use AuthorizesSchoolAdminResource;
}
