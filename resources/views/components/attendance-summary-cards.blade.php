@props(['summary'])

<section class="grid grid-cols-2 sm:grid-cols-5 gap-3">
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
        <div class="text-xs text-[var(--cp-text-muted)]">Present</div>
        <div class="mt-1 text-lg font-semibold text-[var(--cp-success)]">{{ $summary['present'] }}</div>
    </div>
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
        <div class="text-xs text-[var(--cp-text-muted)]">Late</div>
        <div class="mt-1 text-lg font-semibold text-[var(--cp-warning)]">{{ $summary['late'] }}</div>
    </div>
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
        <div class="text-xs text-[var(--cp-text-muted)]">Absent</div>
        <div class="mt-1 text-lg font-semibold text-[var(--cp-danger)]">{{ $summary['absent'] }}</div>
    </div>
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
        <div class="text-xs text-[var(--cp-text-muted)]">Excused</div>
        <div class="mt-1 text-lg font-semibold text-[var(--cp-primary)]">{{ $summary['excused'] }}</div>
    </div>
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
        <div class="text-xs text-[var(--cp-text-muted)]">Attendance Rate</div>
        <div class="mt-1 text-lg font-semibold text-[var(--cp-text)]">{{ $summary['rate'] !== null ? $summary['rate'].'%' : '—' }}</div>
    </div>
</section>
