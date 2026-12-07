<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SchoolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(TenantContext::class)->withoutTenancy(function (): void {
            $school = School::query()->firstOrCreate(
                ['slug' => 'lincoln'],
                [
                    'name' => 'Lincoln Academy',
                    'timezone' => 'UTC',
                    'settings' => [],
                    'is_active' => true,
                ],
            );

            $members = [
                ['email' => 'admin@lincoln.test', 'name' => 'Lincoln Admin', 'role' => UserRole::SchoolAdmin],
                ['email' => 'teacher@lincoln.test', 'name' => 'Ms. Rivera', 'role' => UserRole::Teacher],
                ['email' => 'student@lincoln.test', 'name' => 'Alex Student', 'role' => UserRole::Student],
                ['email' => 'parent@lincoln.test', 'name' => 'Jordan Parent', 'role' => UserRole::Parent],
            ];

            foreach ($members as $member) {
                User::query()->firstOrCreate(
                    ['email' => $member['email']],
                    [
                        'school_id' => $school->id,
                        'name' => $member['name'],
                        'password' => Hash::make('password'),
                        'role' => $member['role'],
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );
            }
        });
    }
}
