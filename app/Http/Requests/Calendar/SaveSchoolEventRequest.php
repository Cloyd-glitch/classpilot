<?php

namespace App\Http\Requests\Calendar;

use App\Enums\EventCategory;
use App\Enums\RecurrenceFrequency;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\User;
use App\Services\Communication\TenantScopeVisibility;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveSchoolEventRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', SchoolEvent::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'location' => ['nullable', 'string', 'max:160'],
            'category' => ['required', 'string', Rule::in(EventCategory::values())],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'is_all_day' => ['sometimes', 'boolean'],
            'school_year_id' => ['nullable', 'integer', $this->existsInSchool('school_years')],
            'section_id' => ['nullable', 'integer', $this->existsInSchool('sections')],
            'school_class_id' => ['nullable', 'integer', $this->existsInSchool('school_classes')],
            'recurrence_frequency' => ['required', 'string', Rule::in(RecurrenceFrequency::values())],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:52'],
            'recurrence_until' => ['nullable', 'date'],
            'recurrence_count' => ['nullable', 'integer', 'min:1', 'max:365'],
            'send_reminder_email' => ['sometimes', 'boolean'],
            'reminder_minutes_before' => ['nullable', 'required_if:send_reminder_email,1', 'integer', 'min:5', 'max:10080'],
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
                $timezone = app(TenantContext::class)->school()?->timezone ?? 'UTC';
                $startsAt = CarbonImmutable::parse((string) $this->input('starts_at'), $timezone);

                if ($this->filled('recurrence_until')) {
                    $until = CarbonImmutable::parse((string) $this->input('recurrence_until'), $timezone)->endOfDay();

                    if ($until->lessThan($startsAt->startOfDay())) {
                        $validator->errors()->add('recurrence_until', 'The recurrence end date must be on or after the event start date.');

                        return;
                    }
                }

                $classId = $this->filled('school_class_id') ? $this->integer('school_class_id') : null;
                $sectionId = $this->filled('section_id') ? $this->integer('section_id') : null;

                if ($classId !== null && $sectionId !== null) {
                    $schoolClass = SchoolClass::query()->find($classId);

                    if ($schoolClass !== null && (int) $schoolClass->section_id !== $sectionId) {
                        $validator->errors()->add('section_id', 'The selected section does not match the chosen class.');

                        return;
                    }
                }

                $allowed = app(TenantScopeVisibility::class)->canManageEventScope(
                    $user,
                    $sectionId,
                    $classId,
                );

                if (! $allowed) {
                    $validator->errors()->add('school_class_id', 'You may only schedule events for classes you teach or sections you advise.');
                }
            },
        ];
    }
}
