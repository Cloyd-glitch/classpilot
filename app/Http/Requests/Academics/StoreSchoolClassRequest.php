<?php

namespace App\Http\Requests\Academics;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Term;
use Illuminate\Validation\Validator;

class StoreSchoolClassRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SchoolClass::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'term_id' => ['required', 'integer', $this->existsInSchool('terms')],
            'section_id' => ['required', 'integer', $this->existsInSchool('sections')],
            'subject_id' => ['required', 'integer', $this->existsInSchool('subjects')],
            'teacher_id' => [
                'required',
                'integer',
                $this->existsInSchool('users')
                    ->where('is_active', true)
                    ->whereIn('role', [UserRole::Teacher->value, UserRole::SchoolAdmin->value]),
            ],
            'room' => ['nullable', 'string', 'max:48'],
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

                $term = Term::query()->find($this->integer('term_id'));
                $section = Section::query()->find($this->integer('section_id'));

                if ($term !== null && $section !== null && $term->school_year_id !== $section->school_year_id) {
                    $validator->errors()->add('section_id', 'The selected section must belong to the same school year as the term.');

                    return;
                }

                $duplicate = SchoolClass::query()
                    ->where('term_id', $this->integer('term_id'))
                    ->where('section_id', $this->integer('section_id'))
                    ->where('subject_id', $this->integer('subject_id'))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('subject_id', 'This subject is already scheduled for the selected section and term.');
                }
            },
        ];
    }
}
