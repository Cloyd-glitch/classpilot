<?php

namespace App\Http\Requests\Tenancy;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $member */
        $member = $this->route('member');

        if (! $member instanceof User) {
            return false;
        }

        return $this->user()?->can('update', $member) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(UserRole::invitableValues())],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
