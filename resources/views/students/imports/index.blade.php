<x-layouts.app title="Import Students">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Student CSV Import</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Upload a CSV file to validate rows, inspect any errors, and import students in the background.
                </p>
            </div>
            <a href="{{ route('students.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                Back to Students
            </a>
        </div>

        <livewire:students.student-import-wizard />
    </div>
</x-layouts.app>
