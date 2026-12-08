<x-layouts.app :title="'Attendance — '.$schoolClass->subject->name">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $schoolClass->term->schoolYear->name }} &middot; {{ $schoolClass->term->name }} &middot; {{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    Attendance: {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
                </h1>
            </div>
            <div class="flex items-center gap-2">
                @if (Route::has('classes.gradebook.index'))
                    <a href="{{ route('classes.gradebook.index', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                        Gradebook
                    </a>
                @endif
                <a href="{{ route('classes.show', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Class Roster
                </a>
            </div>
        </div>

        <livewire:attendance.attendance-sheet :schoolClass="$schoolClass" />
    </div>
</x-layouts.app>
