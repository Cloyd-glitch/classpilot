<?php

namespace App\Http\Requests\Academics;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\GradeLevel;
use Illuminate\Support\Str;

class StoreGradeLevelRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GradeLevel::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'code' => Str::upper(trim((string) $this->input('code'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64', $this->uniqueInSchool('grade_levels', 'name')],
            'code' => ['required', 'string', 'max:24', $this->uniqueInSchool('grade_levels', 'code')],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }
}
