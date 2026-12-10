<?php

namespace App\Actions\Tenancy;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterSchoolAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Create a new school tenant and its initial school administrator.
     *
     * @param  array{school_name: string, school_slug: string, timezone: string, name: string, email: string, password: string}  $data
     * @return array{school: School, admin: User}
     */
    public function execute(array $data): array
    {
        $result = DB::transaction(function () use ($data): array {
            $school = School::query()->create([
                'name' => trim($data['school_name']),
                'slug' => Str::lower(trim($data['school_slug'])),
                'timezone' => $data['timezone'],
                'settings' => [],
                'is_active' => true,
            ]);

            $admin = $this->tenantContext->runForSchool($school, function () use ($school, $data): User {
                return User::query()->create([
                    'school_id' => $school->id,
                    'name' => trim($data['name']),
                    'email' => Str::lower(trim($data['email'])),
                    'password' => $data['password'],
                    'role' => UserRole::SchoolAdmin,
                    'is_active' => true,
                ]);
            });

            return [
                'school' => $school,
                'admin' => $admin,
            ];
        });

        $result['admin']->sendEmailVerificationNotification();

        return $result;
    }
}
