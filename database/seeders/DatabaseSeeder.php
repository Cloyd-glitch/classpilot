<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(TenantContext::class)->withoutTenancy(function (): void {
            User::query()->firstOrCreate(
                ['email' => 'superadmin@classpilot.test'],
                [
                    'school_id' => null,
                    'name' => 'Platform Super Admin',
                    'password' => Hash::make('password'),
                    'role' => UserRole::SuperAdmin,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        });

        $this->call([
            SchoolSeeder::class,
            AcademicSeeder::class,
            StudentSeeder::class,
            CalendarSeeder::class,
        ]);
    }
}
