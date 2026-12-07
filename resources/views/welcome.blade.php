<x-layouts.app title="Welcome">
    @php
        $currentSchool = app(\App\Services\TenantContext::class)->school();
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8">
            <span class="inline-flex items-center gap-2 px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                {{ $currentSchool ? $currentSchool->name : 'Multi-tenant School Operations' }}
            </span>
            <h1 class="mt-4 text-3xl font-semibold tracking-tight text-[var(--cp-text)]">
                {{ $currentSchool ? $currentSchool->name : 'ClassPilot' }}
            </h1>
            <p class="mt-2 text-base text-[var(--cp-text-muted)] max-w-2xl">
                Clean, fast school administration, attendance, gradebooks, and parent portals built for small schools.
            </p>

            <div class="mt-6 flex flex-wrap gap-3">
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.schools.index') : route('dashboard') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                        Go to workspace
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]">
                        Sign in
                    </a>
                    @if (! $currentSchool)
                        <a href="{{ route('register-school.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                            Register your school
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</x-layouts.app>
