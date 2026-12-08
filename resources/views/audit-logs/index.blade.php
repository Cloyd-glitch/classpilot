<x-layouts.app title="Audit Log">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Audit Log</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Immutable history of attendance and grade changes across your school.
            </p>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">When</th>
                            <th class="px-4 py-2.5 font-medium">Actor</th>
                            <th class="px-4 py-2.5 font-medium">Event</th>
                            <th class="px-4 py-2.5 font-medium">Record</th>
                            <th class="px-4 py-2.5 font-medium">Changes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="px-4 py-2.5 text-xs text-[var(--cp-text-muted)] whitespace-nowrap">
                                    {{ $log->created_at?->toDateTimeString() }}
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text)]">{{ $log->actor?->name ?? 'System' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)]">
                                        {{ ucfirst($log->event) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">
                                    {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                </td>
                                <td class="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">
                                    @if ($log->old_values)
                                        <div>old: {{ json_encode($log->old_values) }}</div>
                                    @endif
                                    @if ($log->new_values)
                                        <div>new: {{ json_encode($log->new_values) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No audit entries recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="px-4 py-3 border-t border-[var(--cp-border)]">
                    {{ $logs->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
