<?php

namespace App\Http\Requests\Academics;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Subject;
use Illuminate\Support\Str;

class StoreSubjectRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Subject::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', $this->uniqueInSchool('subjects', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
