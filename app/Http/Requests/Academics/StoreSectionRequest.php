<?php

namespace App\Http\Requests\Academics;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Section;
use Illuminate\Validation\Validator;

class StoreSectionRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Section::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'adviser_user_id' => $this->input('adviser_user_id') ?: null,
            'capacity' => $this->input('capacity') !== '' ? $this->input('capacity') : null,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'school_year_id' => ['required', 'integer', $this->existsInSchool('school_years')],
            'grade_level_id' => ['required', 'integer', $this->existsInSchool('grade_levels')],
            'adviser_user_id' => [
                'nullable',
                'integer',
                $this->existsInSchool('users')
                    ->where('is_active', true)
                    ->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value]),
            ],
            'name' => ['required', 'string', 'max:64'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $duplicate = Section::query()
                    ->where('school_year_id', $this->integer('school_year_id'))
                    ->where('grade_level_id', $this->integer('grade_level_id'))
                    ->where('name', $this->string('name')->toString())
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('name', 'This section already exists for the selected school year and grade level.');
                }
            },
        ];
    }
}
