<?php

namespace App\Http\Requests\Essays;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\SchoolClass;

class ReviewEssayRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('view', $this->schoolClass());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'essay_text' => ['required', 'string', 'min:50', 'max:50000'],
            'focus' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function schoolClass(): SchoolClass
    {
        /** @var SchoolClass $schoolClass */
        $schoolClass = $this->route('schoolClass');

        return $schoolClass;
    }
}
