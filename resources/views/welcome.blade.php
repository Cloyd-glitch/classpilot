<x-layouts.app title="Welcome">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8">
            <span class="inline-flex items-center gap-2 px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                Multi-tenant School Operations
            </span>
            <h1 class="mt-4 text-3xl font-semibold tracking-tight text-[var(--cp-text)]">
                ClassPilot
            </h1>
            <p class="mt-2 text-base text-[var(--cp-text-muted)] max-w-2xl">
                Clean, fast school administration, attendance, gradebooks, and parent portals built for small schools.
            </p>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)]">
                    <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Environment</div>
                    <div class="mt-1 text-sm font-semibold text-[var(--cp-text)]">{{ app()->environment() }}</div>
                </div>
                <div class="p-4 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)]">
                    <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Database Driver</div>
                    <div class="mt-1 text-sm font-semibold text-[var(--cp-text)]">{{ config('database.default') }}</div>
                </div>
                <div class="p-4 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)]">
                    <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Queue Driver</div>
                    <div class="mt-1 text-sm font-semibold text-[var(--cp-text)]">{{ config('queue.default') }}</div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
