<?php

namespace App\Http\Requests\Academics;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Term;
use Illuminate\Validation\Validator;

class StoreTermRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Term::class) ?? false;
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
            'school_year_id' => ['required', 'integer', $this->existsInSchool('school_years')],
            'name' => ['required', 'string', 'max:64'],
            'sequence' => ['required', 'integer', 'min:1', 'max:20'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['required', 'boolean'],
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

                $duplicate = Term::query()
                    ->where('school_year_id', $this->integer('school_year_id'))
                    ->where('name', $this->string('name')->toString())
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('name', 'A term with this name already exists in the selected school year.');
                }
            },
        ];
    }
}
