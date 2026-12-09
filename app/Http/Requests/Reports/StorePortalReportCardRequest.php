<?php

namespace App\Http\Requests\Reports;

use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Student;
use App\Models\Term;

class StorePortalReportCardRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewPortal', Student::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer', $this->existsInSchool('terms')],
        ];
    }

    public function term(): Term
    {
        return Term::query()->findOrFail($this->integer('term_id'));
    }
}
