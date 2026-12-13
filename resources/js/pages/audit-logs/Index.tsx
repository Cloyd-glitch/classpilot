import { router } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';

interface AuditLogRow {
    id: number;
    createdAt: string | null;
    actorName: string;
    eventLabel: string;
    recordLabel: string;
    oldValues: Record<string, unknown> | null;
    newValues: Record<string, unknown> | null;
}

interface AuditLogsIndexProps extends PageProps {
    logs: {
        data: AuditLogRow[];
        currentPage: number;
        lastPage: number;
    };
}

function ChangesCell({ oldValues, newValues }: Pick<AuditLogRow, 'oldValues' | 'newValues'>) {
    if (!oldValues && !newValues) {
        return <span className="text-[var(--cp-text-muted)]">—</span>;
    }
    return (
        <div className="space-y-0.5 font-mono text-xs text-[var(--cp-text-muted)]">
            {oldValues && <div>old: {JSON.stringify(oldValues)}</div>}
            {newValues && <div>new: {JSON.stringify(newValues)}</div>}
        </div>
    );
}

export default function AuditLogsIndex({ logs }: AuditLogsIndexProps) {
    const { data, currentPage, lastPage } = logs;

    return (
        <AppLayout title="Audit Log">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        Audit Log
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Immutable history of attendance and grade changes across your school.
                    </p>
                </div>

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">When</th>
                                    <th className="px-4 py-2.5 font-medium">Actor</th>
                                    <th className="px-4 py-2.5 font-medium">Event</th>
                                    <th className="px-4 py-2.5 font-medium">Record</th>
                                    <th className="px-4 py-2.5 font-medium">Changes</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No audit entries recorded yet.
                                        </td>
                                    </tr>
                                ) : (
                                    data.map((log) => (
                                        <tr key={log.id}>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-xs text-[var(--cp-text-muted)]">
                                                {log.createdAt ?? '—'}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text)]">
                                                {log.actorName}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)] px-2 py-0.5 text-xs font-medium">
                                                    {log.eventLabel}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">
                                                {log.recordLabel}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <ChangesCell
                                                    oldValues={log.oldValues}
                                                    newValues={log.newValues}
                                                />
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {lastPage > 1 && (
                        <div className="flex items-center justify-between border-t border-[var(--cp-border)] px-4 py-3 text-sm">
                            <span className="text-xs text-[var(--cp-text-muted)]">
                                Page {currentPage} of {lastPage}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    disabled={currentPage <= 1}
                                    onClick={() =>
                                        router.get(
                                            '/audit-logs',
                                            { page: currentPage - 1 },
                                            { preserveScroll: true, preserveState: true },
                                        )
                                    }
                                >
                                    Previous
                                </Button>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    disabled={currentPage >= lastPage}
                                    onClick={() =>
                                        router.get(
                                            '/audit-logs',
                                            { page: currentPage + 1 },
                                            { preserveScroll: true, preserveState: true },
                                        )
                                    }
                                >
                                    Next
                                </Button>
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
