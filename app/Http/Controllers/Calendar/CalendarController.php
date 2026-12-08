<?php

namespace App\Http\Controllers\Calendar;

use App\Enums\EventCategory;
use App\Enums\RecurrenceFrequency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calendar\SaveSchoolEventRequest;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use App\Services\Calendar\EventRecurrenceExpander;
use App\Services\Communication\TenantScopeVisibility;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        EventRecurrenceExpander $expander,
        TenantScopeVisibility $visibility,
    ): View {
        Gate::authorize('viewAny', SchoolEvent::class);

        /** @var User $user */
        $user = $request->user();
        $school = $tenantContext->school();
        $timezone = $school?->timezone ?? 'UTC';

        $requestedMonth = (string) $request->query('month', '');
        $activeMonth = preg_match('/^\d{4}-\d{2}$/', $requestedMonth) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $requestedMonth.'-01', $timezone)->startOfMonth()
            : CarbonImmutable::now($timezone)->startOfMonth();

        $gridStart = $activeMonth->startOfWeek(CarbonInterface::SUNDAY);
        $gridEnd = $activeMonth->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY);

        $categoryFilter = $request->query('category');
        $selectedCategory = is_string($categoryFilter) && EventCategory::tryFrom($categoryFilter) !== null
            ? $categoryFilter
            : '';

        $visibleEvents = SchoolEvent::query()
            ->with(['creator', 'section', 'schoolClass.subject'])
            ->when($selectedCategory !== '', fn ($query) => $query->where('category', $selectedCategory))
            ->get()
            ->filter(static fn (SchoolEvent $event): bool => $visibility->canViewEvent($user, $event));

        $occurrences = $expander->expandMany($visibleEvents, $gridStart, $gridEnd, $timezone);
        $occurrencesByDate = $occurrences->groupBy('occurrence_date');

        $monthOccurrences = $occurrences
            ->filter(static fn (array $item): bool => $item['starts_at']->month === $activeMonth->month
                && $item['starts_at']->year === $activeMonth->year)
            ->values();

        $days = [];
        $cursor = $gridStart;
        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $days[] = [
                'date' => $cursor,
                'dateKey' => $dateKey,
                'inMonth' => $cursor->month === $activeMonth->month,
                'isToday' => $cursor->isSameDay(CarbonImmutable::now($timezone)),
                'occurrences' => $occurrencesByDate->get($dateKey, collect()),
            ];
            $cursor = $cursor->addDay();
        }

        $manageableClassIds = $visibility->manageableClassIdsFor($user);
        $manageableSectionIds = $visibility->manageableSectionIdsFor($user);

        return view('calendar.index', [
            'user' => $user,
            'timezone' => $timezone,
            'activeMonth' => $activeMonth,
            'previousMonth' => $activeMonth->subMonth()->format('Y-m'),
            'nextMonth' => $activeMonth->addMonth()->format('Y-m'),
            'selectedCategory' => $selectedCategory,
            'days' => $days,
            'monthOccurrences' => $monthOccurrences,
            'categories' => EventCategory::cases(),
            'frequencies' => RecurrenceFrequency::cases(),
            'manageableClasses' => $user->can('create', SchoolEvent::class) && $manageableClassIds !== []
                ? SchoolClass::query()->with(['subject', 'section'])->whereIn('id', $manageableClassIds)->get()
                : collect(),
            'manageableSections' => $user->can('create', SchoolEvent::class) && $manageableSectionIds !== []
                ? Section::query()->with('gradeLevel')->whereIn('id', $manageableSectionIds)->get()
                : collect(),
            'schoolYears' => $user->isSchoolAdmin()
                ? SchoolYear::query()->orderByDesc('is_current')->orderByDesc('starts_on')->get()
                : collect(),
        ]);
    }

    public function store(SaveSchoolEventRequest $request, TenantContext $tenantContext): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $timezone = $tenantContext->school()?->timezone ?? 'UTC';
        $payload = $this->normalizeEventPayload($request, $timezone);
        $payload['created_by_user_id'] = $user->id;

        $event = SchoolEvent::query()->create($payload);
        $redirectMonth = CarbonImmutable::instance($event->starts_at)->setTimezone($timezone)->format('Y-m');

        return redirect()
            ->route('calendar.index', ['month' => $redirectMonth])
            ->with('status', "Event '{$event->title}' added to calendar.");
    }

    public function update(
        SaveSchoolEventRequest $request,
        SchoolEvent $schoolEvent,
        TenantContext $tenantContext,
    ): RedirectResponse {
        Gate::authorize('update', $schoolEvent);

        $timezone = $tenantContext->school()?->timezone ?? 'UTC';
        $schoolEvent->update($this->normalizeEventPayload($request, $timezone));

        return back()->with('status', "Event '{$schoolEvent->title}' updated.");
    }

    public function destroy(SchoolEvent $schoolEvent): RedirectResponse
    {
        Gate::authorize('delete', $schoolEvent);

        $title = $schoolEvent->title;
        $schoolEvent->delete();

        return back()->with('status', "Event '{$title}' removed.");
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeEventPayload(SaveSchoolEventRequest $request, string $timezone): array
    {
        $startsAt = CarbonImmutable::parse((string) $request->input('starts_at'), $timezone)->utc();
        $endsAt = CarbonImmutable::parse((string) $request->input('ends_at'), $timezone)->utc();
        $frequency = RecurrenceFrequency::from((string) $request->input('recurrence_frequency'));
        $isRecurring = $frequency !== RecurrenceFrequency::None;

        $classId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        $sectionId = $request->filled('section_id') ? $request->integer('section_id') : null;

        if ($classId !== null && $sectionId === null) {
            $sectionId = SchoolClass::query()->whereKey($classId)->value('section_id');
        }

        $sendReminder = $request->boolean('send_reminder_email');

        return [
            'school_year_id' => $request->filled('school_year_id') ? $request->integer('school_year_id') : null,
            'section_id' => $sectionId,
            'school_class_id' => $classId,
            'title' => (string) $request->input('title'),
            'description' => $request->filled('description') ? (string) $request->input('description') : null,
            'location' => $request->filled('location') ? (string) $request->input('location') : null,
            'category' => (string) $request->input('category'),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'is_all_day' => $request->boolean('is_all_day'),
            'recurrence_frequency' => $frequency->value,
            'recurrence_interval' => $isRecurring ? max(1, (int) ($request->input('recurrence_interval') ?? 1)) : 1,
            'recurrence_until' => $isRecurring && $request->filled('recurrence_until')
                ? (string) $request->input('recurrence_until')
                : null,
            'recurrence_count' => $isRecurring && $request->filled('recurrence_count')
                ? $request->integer('recurrence_count')
                : null,
            'send_reminder_email' => $sendReminder,
            'reminder_minutes_before' => $sendReminder ? $request->integer('reminder_minutes_before') : null,
        ];
    }
}
