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
        </div>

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
    </div>
</x-layouts.app>
