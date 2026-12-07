<?php

namespace App\Http\Requests\Academics;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\SchoolYear;

class StoreSchoolYearRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SchoolYear::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'is_current' => $this->boolean('is_current'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64', $this->uniqueInSchool('school_years', 'name')],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['required', 'boolean'],
        ];
    }
}
