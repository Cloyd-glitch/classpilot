<?php

namespace App\Actions\Students;

use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpsertStudentWithGuardianAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Create a student record and optionally attach a guardian within the school tenant.
     *
     * @param  array{
     *   student_number: string,
     *   first_name: string,
     *   last_name: string,
     *   email?: string|null,
     *   section_id?: int|null,
     *   guardian_first_name?: string|null,
     *   guardian_last_name?: string|null,
     *   guardian_email?: string|null,
     *   guardian_phone?: string|null,
     *   guardian_relationship?: string|null
     * }  $data
     */
    public function create(School $school, array $data): Student
    {
        return DB::transaction(function () use ($school, $data): Student {
            return $this->tenantContext->runForSchool($school, function () use ($school, $data): Student {
                $email = isset($data['email']) && $data['email'] !== null && $data['email'] !== ''
                    ? Str::lower(trim($data['email']))
                    : null;

                $linkedUserId = $email !== null
                    ? User::query()->where('email', $email)->where('role', UserRole::Student)->value('id')
                    : null;

                $student = Student::query()->create([
                    'school_id' => $school->id,
                    'user_id' => $linkedUserId,
                    'section_id' => $data['section_id'] ?? null,
                    'student_number' => Str::upper(trim($data['student_number'])),
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'email' => $email,
                    'status' => StudentStatus::Active,
                ]);

                if (! empty($data['guardian_first_name']) && ! empty($data['guardian_last_name'])) {
                    $this->attachGuardian($student, [
                        'first_name' => $data['guardian_first_name'],
                        'last_name' => $data['guardian_last_name'],
                        'email' => $data['guardian_email'] ?? null,
                        'phone' => $data['guardian_phone'] ?? null,
                        'relationship' => $data['guardian_relationship'] ?? GuardianRelationship::Guardian->value,
                        'is_primary' => true,
                    ]);
                }

                return $student;
            });
        });
    }

    /**
     * Find or create a guardian within the student's school and attach them to the student.
     *
     * @param  array{first_name: string, last_name: string, email?: string|null, phone?: string|null, relationship?: string|null, is_primary?: bool}  $guardianData
     */
    public function attachGuardian(Student $student, array $guardianData): Guardian
    {
        $email = isset($guardianData['email']) && $guardianData['email'] !== null && $guardianData['email'] !== ''
            ? Str::lower(trim($guardianData['email']))
            : null;

        $linkedUserId = $email !== null
            ? User::query()->where('email', $email)->where('role', UserRole::Parent)->value('id')
            : null;

        $guardian = null;

        if ($email !== null) {
            $guardian = Guardian::query()->where('email', $email)->first();
        }

        if ($guardian === null) {
            $guardian = Guardian::query()->create([
                'school_id' => $student->school_id,
                'user_id' => $linkedUserId,
                'first_name' => trim($guardianData['first_name']),
                'last_name' => trim($guardianData['last_name']),
                'email' => $email,
                'phone' => isset($guardianData['phone']) && $guardianData['phone'] !== '' ? trim($guardianData['phone']) : null,
            ]);
        }

        $relationship = $guardianData['relationship'] ?? GuardianRelationship::Guardian->value;

        $student->guardians()->syncWithoutDetaching([
            $guardian->id => [
                'school_id' => $student->school_id,
                'relationship' => $relationship,
                'is_primary' => (bool) ($guardianData['is_primary'] ?? false),
            ],
        ]);

        return $guardian;
    }
}
