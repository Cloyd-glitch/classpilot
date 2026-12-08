<x-layouts.app title="Dashboard">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">{{ $school->name }}</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Signed in as {{ $user->name }} &middot; {{ $user->role->label() }}
                </p>
            </div>

            @can('viewAny', \App\Models\User::class)
                <div class="flex items-center gap-2">
                    <a href="{{ route('team.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                        Manage team
                    </a>
                    <a href="{{ route('settings.school.edit') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]">
                        School settings
                    </a>
                </div>
            @endcan

            @can('viewPortal', \App\Models\Student::class)
                <a href="{{ route('portal.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                    {{ $user->isParent() ? 'Open Family Portal' : 'Open My Portal' }}
                </a>
            @endcan
        </div>

        @if ($user->can('viewPortal', \App\Models\Student::class) && $primaryPortalSummary !== null)
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                        {{ $user->isParent() ? 'Family Academic Snapshot' : 'Your Academic Snapshot' }}
                    </p>
                    <h2 class="mt-1 text-base font-semibold text-[var(--cp-text)]">
                        {{ $primaryPortalSummary['student']->fullName() }}
                        @if ($portalStudents->count() > 1)
                            <span class="text-xs font-normal text-[var(--cp-text-muted)]">+ {{ $portalStudents->count() - 1 }} more linked child(ren)</span>
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                        Enrolled classes: {{ $primaryPortalSummary['enrolledCount'] }}
                        &middot; Attendance rate: {{ $primaryPortalSummary['attendance']['rate'] !== null ? $primaryPortalSummary['attendance']['rate'].'%' : 'No attendance recorded' }}
                    </p>
                </div>
                <a href="{{ route('portal.index', ['student_id' => $primaryPortalSummary['student']->id]) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                    View Grades &amp; Attendance
                </a>
            </section>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Your Role</div>
                <div class="mt-2 text-xl font-semibold text-[var(--cp-text)]">{{ $user->role->label() }}</div>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">Subdomain: {{ $school->slug }}.{{ config('app.domain') }}</p>
            </div>

            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Active Members</div>
                <div class="mt-2 text-xl font-semibold text-[var(--cp-text)]">{{ $activeMembersCount }}</div>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">Timezone: {{ $school->timezone }}</p>
            </div>

            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Pending Invitations</div>
                <div class="mt-2 text-xl font-semibold text-[var(--cp-text)]">
                    {{ $user->can('viewAny', \App\Models\Invitation::class) ? $pendingInvitationsCount : '—' }}
                </div>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">
                    {{ $user->can('viewAny', \App\Models\Invitation::class) ? 'Awaiting acceptance' : 'Managed by school admin' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)] flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Upcoming Events (Next 14 Days)</h2>
                    <a href="{{ route('calendar.index') }}" class="text-xs font-medium text-[var(--cp-primary)] hover:underline">
                        Open Calendar
                    </a>
                </div>
                <div class="divide-y divide-[var(--cp-border)]">
                    @forelse ($upcomingEvents as $occurrence)
                        @php($event = $occurrence['event'])
                        <div class="px-5 py-3.5 flex items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-event-category-badge :category="$event->category" />
                                    <span class="font-medium text-sm text-[var(--cp-text)] truncate">{{ $event->title }}</span>
                                </div>
                                <p class="text-xs text-[var(--cp-text-muted)]">
                                    {{ $occurrence['starts_at']->format('D, M j · g:i A') }}
                                    @if ($event->location)
                                        &middot; {{ $event->location }}
                                    @endif
                                    &middot; {{ $event->scopeLabel() }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                            No scheduled events in the next 14 days.
                        </p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)] flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Latest Announcements</h2>
                    <a href="{{ route('announcements.index') }}" class="text-xs font-medium text-[var(--cp-primary)] hover:underline">
                        View All
                    </a>
                </div>
                <div class="divide-y divide-[var(--cp-border)]">
                    @forelse ($recentAnnouncements as $announcement)
                        <article class="px-5 py-3.5 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($announcement->is_pinned)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning)]">
                                        Pinned
                                    </span>
                                @endif
                                <h3 class="text-sm font-medium text-[var(--cp-text)]">{{ $announcement->title }}</h3>
                            </div>
                            <p class="text-xs text-[var(--cp-text-muted)] line-clamp-2">{{ $announcement->body }}</p>
                            <p class="text-xs text-[var(--cp-text-muted)]">
                                {{ $announcement->audienceSummary() }} &middot; {{ $announcement->author?->name ?? 'School Office' }}
                            </p>
                        </article>
                    @empty
                        <p class="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                            No announcements posted yet.
                        </p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
