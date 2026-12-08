<x-layouts.app title="Announcements">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Announcements</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    School-wide and class communications with optional queued email notifications.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('announcements.index') }}" class="flex flex-wrap items-end gap-3 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
            <div class="min-w-48">
                <label for="filter_audience" class="block text-xs font-medium text-[var(--cp-text)]">Audience</label>
                <select id="filter_audience" name="audience" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    <option value="">All Audiences</option>
                    @foreach ($audiences as $audience)
                        <option value="{{ $audience->value }}" @selected($selectedAudience === $audience->value)>
                            {{ $audience->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-52">
                <label for="filter_search" class="block text-xs font-medium text-[var(--cp-text)]">Search</label>
                <input id="filter_search" name="search" type="search" value="{{ $search }}" placeholder="Search title or message..." class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="px-4 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                Filter
            </button>
        </form>

        @if ($user->can('create', \App\Models\Announcement::class) && $manageableAudiences !== [])
            <section
                x-data="{ audience: @js(old('audience', $manageableAudiences[0]->value)) }"
                class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5"
            >
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Post New Announcement</h2>
                <form method="POST" action="{{ route('announcements.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2">
                            <label for="announcement_title" class="block text-xs font-medium text-[var(--cp-text)]">Title</label>
                            <input id="announcement_title" name="title" type="text" required maxlength="180" value="{{ old('title') }}" placeholder="e.g. Midterm Schedule & Early Dismissal" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            @error('title')
                                <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="announcement_audience" class="block text-xs font-medium text-[var(--cp-text)]">Audience</label>
                            <select id="announcement_audience" name="audience" x-model="audience" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                @foreach ($manageableAudiences as $audience)
                                    <option value="{{ $audience->value }}">{{ $audience->label() }}</option>
                                @endforeach
                            </select>
                            @error('audience')
                                <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <template x-if="audience === 'section'">
                        <div>
                            <label for="announcement_section_id" class="block text-xs font-medium text-[var(--cp-text)]">Target Section</label>
                            <select id="announcement_section_id" name="section_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                <option value="">Select section...</option>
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
                    </template>

                    <template x-if="audience === 'school_class'">
                        <div>
                            <label for="announcement_school_class_id" class="block text-xs font-medium text-[var(--cp-text)]">Target Class</label>
                            <select id="announcement_school_class_id" name="school_class_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                                <option value="">Select class...</option>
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
                    </template>

                    <div>
                        <label for="announcement_body" class="block text-xs font-medium text-[var(--cp-text)]">Message</label>
                        <textarea id="announcement_body" name="body" rows="3" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">{{ old('body') }}</textarea>
                        @error('body')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-4">
                            @if ($user->isSchoolAdmin())
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned')) class="rounded border-[var(--cp-border)]">
                                    Pin announcement to top
                                </label>
                            @endif
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                <input type="checkbox" name="send_email" value="1" @checked(old('send_email', true)) class="rounded border-[var(--cp-border)]">
                                Send email notification to audience
                            </label>
                        </div>

                        <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Publish Announcement
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <div class="space-y-4">
            @forelse ($announcements as $announcement)
                <article class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($announcement->is_pinned)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning)]">
                                        Pinned
                                    </span>
                                @endif
                                <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                                    {{ $announcement->audienceSummary() }}
                                </span>
                                @if ($announcement->email_dispatched_at !== null)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]">
                                        Emailed to {{ $announcement->email_recipients_count }} recipients
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-lg font-semibold text-[var(--cp-text)]">{{ $announcement->title }}</h2>
                            <p class="text-xs text-[var(--cp-text-muted)]">
                                By {{ $announcement->author?->name ?? 'School Office' }} &middot; {{ $announcement->published_at?->toFormattedDateString() }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @can('update', $announcement)
                                @if ($user->isSchoolAdmin())
                                    <form method="POST" action="{{ route('announcements.pin', $announcement) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                            {{ $announcement->is_pinned ? 'Unpin' : 'Pin' }}
                                        </button>
                                    </form>
                                @endif
                                @if ($announcement->email_dispatched_at === null)
                                    <form method="POST" action="{{ route('announcements.send-email', $announcement) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-primary)] text-[var(--cp-primary)] hover:bg-[var(--cp-primary-soft)] cursor-pointer">
                                            Send Email
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('delete', $announcement)
                                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    <div class="text-sm text-[var(--cp-text)] whitespace-pre-line">{{ $announcement->body }}</div>
                </article>
            @empty
                <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8 text-center text-sm text-[var(--cp-text-muted)]">
                    No announcements match the selected filters.
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>
