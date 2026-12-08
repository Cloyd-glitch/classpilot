<x-layouts.app title="School Calendar">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">School Calendar</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ $activeMonth->format('F Y') }} &middot; Timezone: {{ $timezone }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('calendar.index', array_filter(['month' => $previousMonth, 'category' => $selectedCategory])) }}" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Previous Month
                </a>
                <a href="{{ route('calendar.index', array_filter(['category' => $selectedCategory])) }}" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Today
                </a>
                <a href="{{ route('calendar.index', array_filter(['month' => $nextMonth, 'category' => $selectedCategory])) }}" class="px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Next Month
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('calendar.index') }}" class="flex flex-wrap items-end gap-3 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
            <input type="hidden" name="month" value="{{ $activeMonth->format('Y-m') }}">
            <div>
                <label for="calendar_filter_category" class="block text-xs font-medium text-[var(--cp-text)]">Category</label>
                <select id="calendar_filter_category" name="category" class="mt-1 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>
                            {{ $category->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                Filter
            </button>
        </form>

        @can('create', \App\Models\SchoolEvent::class)
            <section
                x-data="{
                    frequency: @js(old('recurrence_frequency', 'none')),
                    sendReminder: @js((bool) old('send_reminder_email', false)),
                }"
                class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5"
            >
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Schedule New Event</h2>
                <form method="POST" action="{{ route('calendar.events.store') }}" class="mt-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @csrf

                    <div class="lg:col-span-2">
                        <label for="event_title" class="block text-xs font-medium text-[var(--cp-text)]">Event Title</label>
                        <input id="event_title" name="title" type="text" required maxlength="160" value="{{ old('title') }}" placeholder="e.g. Parent-Teacher Conference" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                        @error('title')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="event_category" class="block text-xs font-medium text-[var(--cp-text)]">Event Category</label>
                        <select id="event_category" name="category" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(old('category', 'school_event') === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="event_starts_at" class="block text-xs font-medium text-[var(--cp-text)]">Starts At</label>
                        <input id="event_starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at', $activeMonth->setTime(9, 0)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                        @error('starts_at')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="event_ends_at" class="block text-xs font-medium text-[var(--cp-text)]">Ends At</label>
                        <input id="event_ends_at" name="ends_at" type="datetime-local" required value="{{ old('ends_at', $activeMonth->setTime(10, 0)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                        @error('ends_at')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="event_location" class="block text-xs font-medium text-[var(--cp-text)]">Location (Optional)</label>
                        <input id="event_location" name="location" type="text" maxlength="160" value="{{ old('location') }}" placeholder="e.g. Auditorium / Room 101" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                    </div>

                    @if ($manageableClasses->isNotEmpty())
                        <div>
                            <label for="event_school_class_id" class="block text-xs font-medium text-[var(--cp-text)]">
                                Class {{ $user->isSchoolAdmin() ? '(Optional)' : '(Required unless section advised)' }}
                            </label>
                            <select id="event_school_class_id" name="school_class_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                @if ($user->isSchoolAdmin())
                                    <option value="">All School / Section Scope</option>
                                @else
                                    <option value="">Select class...</option>
                                @endif
                                @foreach ($manageableClasses as $classItem)
                                    <option value="{{ $classItem->id }}" @selected((string) old('school_class_id') === (string) $classItem->id)>
                                        {{ $classItem->subject->code }} · {{ $classItem->subject->name }} ({{ $classItem->section->name }})
                                    </option>
                                @endforeach
                            </select>
                            @error('school_class_id')
                                <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @if ($manageableSections->isNotEmpty())
                        <div>
                            <label for="event_section_id" class="block text-xs font-medium text-[var(--cp-text)]">Section (Optional)</label>
                            <select id="event_section_id" name="section_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                <option value="">None / From Class</option>
                                @foreach ($manageableSections as $section)
                                    <option value="{{ $section->id }}" @selected((string) old('section_id') === (string) $section->id)>
                                        {{ $section->gradeLevel->name }} — {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('section_id')
                                <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="event_recurrence_frequency" class="block text-xs font-medium text-[var(--cp-text)]">Recurrence</label>
                        <select id="event_recurrence_frequency" name="recurrence_frequency" x-model="frequency" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            @foreach ($frequencies as $frequency)
                                <option value="{{ $frequency->value }}">{{ $frequency->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <template x-if="frequency !== 'none'">
                        <div class="lg:col-span-3 grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] p-3">
                            <div>
                                <label for="event_recurrence_interval" class="block text-xs font-medium text-[var(--cp-text)]">Repeat Every (N intervals)</label>
                                <input id="event_recurrence_interval" name="recurrence_interval" type="number" min="1" max="52" value="{{ old('recurrence_interval', 1) }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="event_recurrence_until" class="block text-xs font-medium text-[var(--cp-text)]">Repeat Until Date (Optional)</label>
                                <input id="event_recurrence_until" name="recurrence_until" type="date" value="{{ old('recurrence_until') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                @error('recurrence_until')
                                    <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="event_recurrence_count" class="block text-xs font-medium text-[var(--cp-text)]">Max Occurrences (Optional)</label>
                                <input id="event_recurrence_count" name="recurrence_count" type="number" min="1" max="365" value="{{ old('recurrence_count') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            </div>
                        </div>
                    </template>

                    <div class="md:col-span-2 lg:col-span-3">
                        <label for="event_description" class="block text-xs font-medium text-[var(--cp-text)]">Description (Optional)</label>
                        <textarea id="event_description" name="description" rows="2" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div class="md:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                <input type="checkbox" name="is_all_day" value="1" @checked(old('is_all_day')) class="rounded border-[var(--cp-border)]">
                                All-day event
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                <input type="checkbox" name="send_reminder_email" value="1" x-model="sendReminder" class="rounded border-[var(--cp-border)]">
                                Queue reminder email
                            </label>
                            <template x-if="sendReminder">
                                <div class="inline-flex items-center gap-2">
                                    <label for="event_reminder_minutes" class="text-xs text-[var(--cp-text-muted)]">Lead time</label>
                                    <select id="event_reminder_minutes" name="reminder_minutes_before" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-xs">
                                        <option value="15" @selected((string) old('reminder_minutes_before', '60') === '15')>15 minutes before</option>
                                        <option value="60" @selected((string) old('reminder_minutes_before', '60') === '60')>1 hour before</option>
                                        <option value="1440" @selected((string) old('reminder_minutes_before', '60') === '1440')>1 day before</option>
                                    </select>
                                </div>
                            </template>
                        </div>

                        <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add Event
                        </button>
                    </div>
                </form>
            </section>
        @endcan

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="hidden md:grid md:grid-cols-7 bg-[var(--cp-surface-muted)] border-b border-[var(--cp-border)] text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                    <div class="px-3 py-2">{{ $weekday }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-1 md:grid-cols-7 divide-y md:divide-y-0 md:gap-px bg-[var(--cp-border)]">
                @foreach ($days as $day)
                    <div class="min-h-28 p-2.5 {{ $day['inMonth'] ? 'bg-[var(--cp-surface)]' : 'bg-[var(--cp-surface-muted)]/60' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold {{ $day['isToday'] ? 'px-1.5 py-0.5 rounded bg-[var(--cp-primary)] text-white' : ($day['inMonth'] ? 'text-[var(--cp-text)]' : 'text-[var(--cp-text-muted)]') }}">
                                {{ $day['date']->format('j') }}
                            </span>
                        </div>
                        <div class="mt-1.5 space-y-1">
                            @foreach ($day['occurrences'] as $occurrence)
                                @php($event = $occurrence['event'])
                                <div class="rounded border px-1.5 py-1 text-[11px] leading-tight {{ $event->category->badgeClasses() }}">
                                    <div class="font-medium truncate">{{ $event->title }}</div>
                                    <div>{{ $event->is_all_day ? 'All day' : $occurrence['starts_at']->format('g:i A') }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Agenda for {{ $activeMonth->format('F Y') }}</h2>
            </div>
            <div class="divide-y divide-[var(--cp-border)]">
                @forelse ($monthOccurrences as $occurrence)
                    @php($event = $occurrence['event'])
                    <div class="px-5 py-4 flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-event-category-badge :category="$event->category" />
                                <h3 class="text-sm font-semibold text-[var(--cp-text)]">{{ $event->title }}</h3>
                                <span class="text-xs text-[var(--cp-text-muted)]">&middot; {{ $event->scopeLabel() }}</span>
                            </div>
                            <p class="text-xs text-[var(--cp-text-muted)]">
                                {{ $occurrence['starts_at']->format('D, M j, Y · g:i A') }} – {{ $occurrence['ends_at']->format('g:i A') }}
                                @if ($event->location)
                                    &middot; {{ $event->location }}
                                @endif
                                &middot; {{ $event->recurrenceSummary() }}
                                @if ($event->send_reminder_email)
                                    &middot; Reminder {{ $event->reminder_minutes_before }}m prior
                                @endif
                            </p>
                            @if ($event->description)
                                <p class="text-sm text-[var(--cp-text)]">{{ $event->description }}</p>
                            @endif
                        </div>

                        @can('delete', $event)
                            <form method="POST" action="{{ route('calendar.events.destroy', $event) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                    Delete Event
                                </button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                        No events scheduled for {{ $activeMonth->format('F Y') }}.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
