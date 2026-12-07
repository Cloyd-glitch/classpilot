<?php

namespace App\Http\Requests\Students;

use App\Enums\StudentStatus;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Student;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        /** @var Student|null $student */
        $student = $this->route('student');

        return $student instanceof Student && ($this->user()?->can('update', $student) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));

        $this->merge([
            'student_number' => Str::upper(trim((string) $this->input('student_number'))),
            'first_name' => trim((string) $this->input('first_name')),
            'last_name' => trim((string) $this->input('last_name')),
            'email' => $email !== '' ? Str::lower($email) : null,
            'section_id' => $this->input('section_id') ?: null,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'student_number' => ['required', 'string', 'max:48', $this->uniqueInSchool('students', 'student_number')->ignore($student->id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255', $this->uniqueInSchool('students', 'email')->ignore($student->id)],
            'section_id' => ['nullable', 'integer', $this->existsInSchool('sections')],
            'status' => ['required', 'string', Rule::enum(StudentStatus::class)],
        ];
    }
}
