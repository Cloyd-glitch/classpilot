<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class StudentImportPolicy
{
    use AuthorizesSchoolAdminResource;
}
