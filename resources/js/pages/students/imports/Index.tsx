import { useEffect, useRef } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface ActiveImport {
    id: number;
    originalFilename: string;
    status: string;
    statusLabel: string;
    inProgress: boolean;
    totalRows: number;
    validRows: number;
    errorRows: number;
    importedRows: number;
    errorSummary: string | null;
    completedAtHuman: string | null;
    canConfirm: boolean;
}

interface RowItem {
    id: number;
    rowNumber: number;
    studentNumber: string;
    name: string;
    sectionName: string;
    isValid: boolean;
    statusLabel: string;
    notes: string;
}

interface PaginationInfo {
    currentPage: number;
    lastPage: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface RecentImport {
    id: number;
    originalFilename: string;
    statusLabel: string;
    importedRows: number;
    totalRows: number;
    errorRows: number;
    uploadedByName: string | null;
}

interface ImportsIndexProps extends PageProps {
    activeImport: ActiveImport | null;
    rows: RowItem[];
    pagination: PaginationInfo | null;
    rowFilter: string;
    recentImports: RecentImport[];
}

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]';
const thClass = 'px-4 py-2 font-medium';
const tdClass = 'px-4 py-2';
const filterButtonClass = (active: boolean) =>
    cn(
        'px-2.5 py-1 rounded-[var(--cp-radius-sm)] cursor-pointer',
        active
            ? 'bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)] font-medium'
            : 'text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]',
    );

function importUrl(params: Record<string, string | number>): string {
    const search = new URLSearchParams();
    for (const [key, value] of Object.entries(params)) {
        if (value !== '' && value !== 0) search.set(key, String(value));
    }
    const qs = search.toString();
    return `/students/imports${qs ? `?${qs}` : ''}`;
}

export default function ImportsIndex({
    activeImport,
    rows,
    pagination,
    rowFilter,
    recentImports,
}: ImportsIndexProps) {
    const { flash } = usePage<ImportsIndexProps>().props;
    const fileInputRef = useRef<HTMLInputElement>(null);

    const uploadForm = useForm<{ csv_file: File | null }>({ csv_file: null });

    const inProgress = activeImport?.inProgress ?? false;

    useEffect(() => {
        if (!inProgress) return;
        const interval = setInterval(() => {
            router.reload({ only: ['activeImport', 'rows', 'pagination', 'recentImports'] });
        }, 1500);
        return () => clearInterval(interval);
    }, [inProgress]);

    function submitUpload(e: React.FormEvent) {
        e.preventDefault();
        uploadForm.post('/students/imports', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset();
                if (fileInputRef.current) fileInputRef.current.value = '';
            },
        });
    }

    function confirmImport() {
        if (!activeImport) return;
        router.post(`/students/imports/${activeImport.id}/confirm`, {}, { preserveScroll: true });
    }

    return (
        <AppLayout title="Import Students">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Student CSV Import
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            Upload a CSV file to validate rows, inspect any errors, and import
                            students in the background.
                        </p>
                    </div>
                    <Link
                        href="/students"
                        className="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]"
                    >
                        Back to Students
                    </Link>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm text-[var(--cp-success-text)]"
                    >
                        {flash.status}
                    </div>
                )}

                <section className={cn(cardClass, 'p-5')}>
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Upload Student &amp; Guardian CSV
                            </h2>
                            <p className="mt-1 text-xs text-[var(--cp-text-muted)]">
                                Required columns: <code>student_number</code>,{' '}
                                <code>first_name</code>, <code>last_name</code>. Optional:{' '}
                                <code>email</code>, <code>school_year</code>,{' '}
                                <code>grade_level_code</code>, <code>section_name</code>, and
                                guardian fields.
                            </p>
                        </div>
                        <a
                            href="/students/imports/template.csv"
                            className="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]"
                        >
                            Download CSV Template
                        </a>
                    </div>

                    <form onSubmit={submitUpload} className="mt-4 flex flex-wrap items-end gap-3">
                        <div className="min-w-60 flex-1">
                            <Field
                                label="CSV file (max 5 MB)"
                                htmlFor="csv_upload"
                                error={uploadForm.errors.csv_file}
                            >
                                <input
                                    ref={fileInputRef}
                                    id="csv_upload"
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(e) =>
                                        uploadForm.setData('csv_file', e.target.files?.[0] ?? null)
                                    }
                                    className="mt-1 block w-full text-sm text-[var(--cp-text-muted)]"
                                />
                            </Field>
                        </div>
                        <Button type="submit" disabled={uploadForm.processing}>
                            {uploadForm.processing ? 'Uploading...' : 'Parse & Preview'}
                        </Button>
                    </form>
                </section>

                {activeImport && (
                    <section className={cn(cardClass, 'overflow-hidden')}>
                        <div className="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--cp-border)] px-5 py-4">
                            <div>
                                <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                    Import #{activeImport.id} — {activeImport.originalFilename}
                                </h2>
                                <p className="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                                    Status:{' '}
                                    <strong className="text-[var(--cp-text)]">
                                        {activeImport.statusLabel}
                                    </strong>
                                    {activeImport.completedAtHuman
                                        ? ` · Finished ${activeImport.completedAtHuman}`
                                        : ''}
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                {activeImport.errorRows > 0 && (
                                    <a
                                        href={`/students/imports/${activeImport.id}/errors.csv`}
                                        className="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)]"
                                    >
                                        Download Error Report ({activeImport.errorRows})
                                    </a>
                                )}

                                {activeImport.canConfirm && (
                                    <Button type="button" size="sm" onClick={confirmImport}>
                                        Import {activeImport.validRows} Valid Student(s)
                                    </Button>
                                )}
                            </div>
                        </div>

                        {activeImport.errorSummary && (
                            <div className="m-5 rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]">
                                {activeImport.errorSummary}
                            </div>
                        )}

                        <div className="grid grid-cols-2 gap-3 border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] p-5 sm:grid-cols-4">
                            <div>
                                <div className="text-xs text-[var(--cp-text-muted)]">
                                    Total Rows
                                </div>
                                <div className="text-lg font-semibold text-[var(--cp-text)]">
                                    {activeImport.totalRows}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-[var(--cp-text-muted)]">
                                    Valid Rows
                                </div>
                                <div className="text-lg font-semibold text-[var(--cp-success-text)]">
                                    {activeImport.validRows}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-[var(--cp-text-muted)]">Errors</div>
                                <div className="text-lg font-semibold text-[var(--cp-danger-text)]">
                                    {activeImport.errorRows}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-[var(--cp-text-muted)]">Imported</div>
                                <div className="text-lg font-semibold text-[var(--cp-primary-text)]">
                                    {activeImport.importedRows}
                                </div>
                            </div>
                        </div>

                        {activeImport.totalRows > 0 && (
                            <>
                                <div className="flex items-center gap-2 border-b border-[var(--cp-border)] px-5 py-3 text-xs">
                                    <span className="text-[var(--cp-text-muted)]">Show:</span>
                                    {(['all', 'errors', 'valid'] as const).map((key) => (
                                        <Link
                                            key={key}
                                            href={importUrl({
                                                import: activeImport.id,
                                                filter: key === 'all' ? '' : key,
                                            })}
                                            preserveScroll
                                            className={filterButtonClass(rowFilter === key)}
                                        >
                                            {key === 'all'
                                                ? 'All'
                                                : key === 'errors'
                                                  ? 'Errors only'
                                                  : 'Valid only'}
                                        </Link>
                                    ))}
                                </div>

                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                            <tr>
                                                <th className={thClass}>Row</th>
                                                <th className={thClass}>Student ID</th>
                                                <th className={thClass}>Name</th>
                                                <th className={thClass}>Section</th>
                                                <th className={thClass}>Status</th>
                                                <th className={thClass}>Validation / Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[var(--cp-border)]">
                                            {rows.length === 0 ? (
                                                <tr>
                                                    <td
                                                        colSpan={6}
                                                        className={cn(
                                                            tdClass,
                                                            'py-6 text-center text-[var(--cp-text-muted)]',
                                                        )}
                                                    >
                                                        No rows match this filter.
                                                    </td>
                                                </tr>
                                            ) : (
                                                rows.map((row) => (
                                                    <tr key={row.id}>
                                                        <td
                                                            className={cn(
                                                                tdClass,
                                                                'font-mono text-xs text-[var(--cp-text-muted)]',
                                                            )}
                                                        >
                                                            {row.rowNumber}
                                                        </td>
                                                        <td
                                                            className={cn(
                                                                tdClass,
                                                                'font-mono text-xs',
                                                            )}
                                                        >
                                                            {row.studentNumber}
                                                        </td>
                                                        <td className={tdClass}>{row.name}</td>
                                                        <td
                                                            className={cn(
                                                                tdClass,
                                                                'text-[var(--cp-text-muted)]',
                                                            )}
                                                        >
                                                            {row.sectionName}
                                                        </td>
                                                        <td className={tdClass}>
                                                            <span
                                                                className={cn(
                                                                    'inline-flex rounded-[var(--cp-radius-sm)] px-2 py-0.5 text-xs font-medium',
                                                                    row.isValid
                                                                        ? 'bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]'
                                                                        : 'bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]',
                                                                )}
                                                            >
                                                                {row.statusLabel}
                                                            </span>
                                                        </td>
                                                        <td
                                                            className={cn(
                                                                tdClass,
                                                                'text-xs',
                                                                row.isValid
                                                                    ? 'text-[var(--cp-text-muted)]'
                                                                    : 'text-[var(--cp-danger-text)]',
                                                            )}
                                                        >
                                                            {row.notes}
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>

                                {pagination && pagination.lastPage > 1 && (
                                    <div className="flex items-center justify-between border-t border-[var(--cp-border)] px-4 py-3 text-sm text-[var(--cp-text-muted)]">
                                        <span>
                                            {pagination.from ?? 0}–{pagination.to ?? 0} of{' '}
                                            {pagination.total}
                                        </span>
                                        <div className="flex items-center gap-2">
                                            {pagination.currentPage > 1 && (
                                                <Link
                                                    href={importUrl({
                                                        import: activeImport.id,
                                                        filter:
                                                            rowFilter === 'all' ? '' : rowFilter,
                                                        page: pagination.currentPage - 1,
                                                    })}
                                                    preserveScroll
                                                    className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1 hover:bg-[var(--cp-surface-muted)]"
                                                >
                                                    Previous
                                                </Link>
                                            )}
                                            <span>
                                                Page {pagination.currentPage} of{' '}
                                                {pagination.lastPage}
                                            </span>
                                            {pagination.currentPage < pagination.lastPage && (
                                                <Link
                                                    href={importUrl({
                                                        import: activeImport.id,
                                                        filter:
                                                            rowFilter === 'all' ? '' : rowFilter,
                                                        page: pagination.currentPage + 1,
                                                    })}
                                                    preserveScroll
                                                    className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1 hover:bg-[var(--cp-surface-muted)]"
                                                >
                                                    Next
                                                </Link>
                                            )}
                                        </div>
                                    </div>
                                )}
                            </>
                        )}
                    </section>
                )}

                {recentImports.length > 0 && (
                    <section className={cn(cardClass, 'overflow-hidden')}>
                        <div className="border-b border-[var(--cp-border)] px-5 py-3">
                            <h2 className="text-sm font-semibold text-[var(--cp-text)]">
                                Recent Imports
                            </h2>
                        </div>
                        <div className="divide-y divide-[var(--cp-border)] text-sm">
                            {recentImports.map((past) => (
                                <div
                                    key={past.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-5 py-2.5"
                                >
                                    <div>
                                        <Link
                                            href={importUrl({ import: past.id })}
                                            preserveScroll
                                            className="font-medium text-[var(--cp-primary-text)] hover:underline"
                                        >
                                            #{past.id} · {past.originalFilename}
                                        </Link>
                                        <span className="ml-2 text-xs text-[var(--cp-text-muted)]">
                                            {past.statusLabel} · {past.importedRows}/
                                            {past.totalRows} imported
                                            {past.uploadedByName
                                                ? ` · by ${past.uploadedByName}`
                                                : ''}
                                        </span>
                                    </div>
                                    {past.errorRows > 0 && (
                                        <a
                                            href={`/students/imports/${past.id}/errors.csv`}
                                            className="text-xs text-[var(--cp-danger-text)] hover:underline"
                                        >
                                            Errors CSV ({past.errorRows})
                                        </a>
                                    )}
                                </div>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
