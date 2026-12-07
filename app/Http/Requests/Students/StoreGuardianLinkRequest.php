<?php

namespace App\Http\Requests\Students;

use App\Enums\GuardianRelationship;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Student;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreGuardianLinkRequest extends TenantFormRequest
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
            'first_name' => trim((string) $this->input('first_name')),
            'last_name' => trim((string) $this->input('last_name')),
            'email' => $email !== '' ? Str::lower($email) : null,
            'phone' => trim((string) $this->input('phone')) ?: null,
            'is_primary' => $this->boolean('is_primary'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'relationship' => ['required', 'string', Rule::in(GuardianRelationship::values())],
            'is_primary' => ['required', 'boolean'],
        ];
    }
}
