<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportType;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\ReportExport;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\Reports\ReportAccess;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportExportRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', ReportExport::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isReportCard = $this->input('type') === ReportType::ReportCard->value;
        $isAttendance = $this->input('type') === ReportType::AttendanceSummary->value;

        return [
            'type' => ['required', 'string', Rule::in(ReportType::values())],
            'term_id' => [Rule::requiredIf($isReportCard), 'nullable', 'integer', $this->existsInSchool('terms')],
            'section_id' => [
                Rule::requiredIf($isReportCard && ! $this->filled('student_id')),
                'nullable', 'integer', $this->existsInSchool('sections'),
            ],
            'student_id' => ['nullable', 'integer', $this->existsInSchool('students')],
            'school_class_id' => [Rule::requiredIf($isAttendance), 'nullable', 'integer', $this->existsInSchool('school_classes')],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section_id.required' => 'Choose a section or a single student for the report card.',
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

                /** @var User $user */
                $user = $this->user();
                $access = app(ReportAccess::class);

                if ($this->reportType() === ReportType::AttendanceSummary) {
                    if (! $access->canReportOnClass($user, $this->schoolClass())) {
                        $validator->errors()->add('school_class_id', 'You may only create attendance summaries for classes you teach.');
                    }

                    return;
                }

                $student = $this->student();

                if ($student !== null) {
                    if (! $access->canReportOnStudent($user, $student)) {
                        $validator->errors()->add('student_id', 'You may only create report cards for students in sections you advise.');
                    }

                    return;
                }

                $section = $this->section();

                if (! $access->canReportOnSection($user, $section)) {
                    $validator->errors()->add('section_id', 'You may only create report cards for sections you advise.');
                } elseif ($section->school_year_id !== $this->term()->school_year_id) {
                    $validator->errors()->add('term_id', 'The term must belong to the same school year as the section.');
                }
            },
        ];
    }

    public function reportType(): ReportType
    {
        return ReportType::from((string) $this->input('type'));
    }

    public function term(): Term
    {
        return Term::query()->findOrFail($this->integer('term_id'));
    }

    public function section(): Section
    {
        return Section::query()->findOrFail($this->integer('section_id'));
    }

    public function student(): ?Student
    {
        return $this->filled('student_id')
            ? Student::query()->with('section')->findOrFail($this->integer('student_id'))
            : null;
    }

    public function schoolClass(): SchoolClass
    {
        return SchoolClass::query()->findOrFail($this->integer('school_class_id'));
    }
}
