<?php

namespace App\Http\Requests\Announcements;

use App\Enums\AnnouncementAudience;
use App\Http\Requests\Concerns\TenantFormRequest;
use App\Models\Announcement;
use App\Models\User;
use App\Services\Communication\TenantScopeVisibility;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAnnouncementRequest extends TenantFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', Announcement::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', 'string', Rule::in(AnnouncementAudience::values())],
            'section_id' => ['nullable', 'required_if:audience,section', 'integer', $this->existsInSchool('sections')],
            'school_class_id' => ['nullable', 'required_if:audience,school_class', 'integer', $this->existsInSchool('school_classes')],
            'is_pinned' => ['sometimes', 'boolean'],
            'send_email' => ['sometimes', 'boolean'],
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
                $audience = AnnouncementAudience::from((string) $this->input('audience'));
                $sectionId = $audience === AnnouncementAudience::Section && $this->filled('section_id')
                    ? $this->integer('section_id')
                    : null;
                $classId = $audience === AnnouncementAudience::SchoolClass && $this->filled('school_class_id')
                    ? $this->integer('school_class_id')
                    : null;

                $allowed = app(TenantScopeVisibility::class)->canManageAnnouncementScope(
                    $user,
                    $audience,
                    $sectionId,
                    $classId,
                );

                if (! $allowed) {
                    $validator->errors()->add('audience', 'You may only publish announcements to classes you teach or sections you advise.');
                }
            },
        ];
    }
}
