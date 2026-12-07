<x-layouts.app :title="$schoolClass->subject->name">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $schoolClass->term->schoolYear->name }} &middot; {{ $schoolClass->term->name }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
                </h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}
                    &middot; Teacher: {{ $schoolClass->teacher->name }}
                    @if ($schoolClass->room)
                        &middot; Room {{ $schoolClass->room }}
                    @endif
                </p>
            </div>
            <a href="{{ route('classes.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                Back to Classes
            </a>
        </div>
    </div>
</x-layouts.app>
