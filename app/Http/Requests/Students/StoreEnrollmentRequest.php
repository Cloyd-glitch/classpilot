<?php

namespace App\Http\Requests\Students;

use App\Enums\StudentStatus;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Enrollment;
use App\Models\SchoolClass;

class StoreEnrollmentRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        /** @var SchoolClass|null $schoolClass */
        $schoolClass = $this->route('schoolClass');

        return $schoolClass instanceof SchoolClass
            && ($this->user()?->can('create', [Enrollment::class, $schoolClass]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                $this->existsInSchool('students')->where('status', StudentStatus::Active->value),
            ],
        ];
    }
}
