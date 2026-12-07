<?php

namespace App\Http\Requests\Students;

use App\Enums\GuardianRelationship;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Student;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Student::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));
        $guardianEmail = trim((string) $this->input('guardian_email'));

        $this->merge([
            'student_number' => Str::upper(trim((string) $this->input('student_number'))),
            'first_name' => trim((string) $this->input('first_name')),
            'last_name' => trim((string) $this->input('last_name')),
            'email' => $email !== '' ? Str::lower($email) : null,
            'section_id' => $this->input('section_id') ?: null,
            'guardian_first_name' => trim((string) $this->input('guardian_first_name')) ?: null,
            'guardian_last_name' => trim((string) $this->input('guardian_last_name')) ?: null,
            'guardian_email' => $guardianEmail !== '' ? Str::lower($guardianEmail) : null,
            'guardian_phone' => trim((string) $this->input('guardian_phone')) ?: null,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'student_number' => ['required', 'string', 'max:48', $this->uniqueInSchool('students', 'student_number')],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255', $this->uniqueInSchool('students', 'email')],
            'section_id' => ['nullable', 'integer', $this->existsInSchool('sections')],
            'guardian_first_name' => ['nullable', 'required_with:guardian_last_name,guardian_email,guardian_phone', 'string', 'max:80'],
            'guardian_last_name' => ['nullable', 'required_with:guardian_first_name,guardian_email,guardian_phone', 'string', 'max:80'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
            'guardian_relationship' => ['nullable', 'string', Rule::in(GuardianRelationship::values())],
        ];
    }
}
