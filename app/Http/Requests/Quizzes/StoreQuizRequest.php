<?php

namespace App\Http\Requests\Quizzes;

use App\Enums\QuizQuestionType;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class StoreQuizRequest extends TenantFormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'topic' => ['nullable', 'string', 'max:1000'],
            'question_count' => ['required', 'integer', 'min:1', 'max:50'],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => [Rule::in(QuizQuestionType::values())],
        ];
    }

    public function schoolClass(): SchoolClass
    {
        /** @var SchoolClass $schoolClass */
        $schoolClass = $this->route('schoolClass');

        return $schoolClass;
    }
}
