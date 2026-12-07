<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesSchoolAdminResource;

class TermPolicy
{
    use AuthorizesSchoolAdminResource;
}
