<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'attendance_session_id' => fn (array $attributes): int => AttendanceSession::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'school_class_id' => function (array $attributes): int {
                $session = AttendanceSession::query()
                    ->withoutGlobalScope(SchoolScope::class)
                    ->findOrFail($attributes['attendance_session_id']);

                return $session->school_class_id;
            },
            'student_id' => fn (array $attributes): int => Student::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'status' => AttendanceStatus::Present,
            'remarks' => null,
            'recorded_by_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::Teacher,
            ])->id,
            'notified_at' => null,
        ];
    }
}
