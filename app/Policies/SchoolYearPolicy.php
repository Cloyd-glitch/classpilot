<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class SchoolYearPolicy
{
    use AuthorizesSchoolAdminResource;
}
