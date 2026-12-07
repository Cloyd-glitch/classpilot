<?php

namespace App\Http\Requests\Auth;

use App\Models\School;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = $this->input('school_slug');
        $rawName = $this->input('school_name');

        $this->merge([
            'school_slug' => Str::slug(is_string($rawSlug) && $rawSlug !== '' ? $rawSlug : (string) $rawName),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'min:2', 'max:120'],
            'school_slug' => [
                'required',
                'string',
                'min:2',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(School::RESERVED_SLUGS),
                Rule::unique('schools', 'slug'),
            ],
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
