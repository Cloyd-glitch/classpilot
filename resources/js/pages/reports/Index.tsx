import { router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useEffect } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface OptionItem {
    id: number;
    label: string;
}

interface ReportExportItem {
    id: number;
    title: string;
    typeLabel: string;
    dateRange: string | null;
    requestedAt: string;
    requestedByName: string;
    status: string;
    statusLabel: string;
    isInProgress: boolean;
    isCompleted: boolean;
    errorMessage: string | null;
    isDownloadable: boolean;
    downloadUrl: string;
}

interface ReportsIndexProps extends PageProps {
    isAdmin: boolean;
    retentionDays: number;
    terms: OptionItem[];
    sections: OptionItem[];
    students: OptionItem[];
    schoolClasses: OptionItem[];
    reportExports: {
        data: ReportExportItem[];
        currentPage: number;
        lastPage: number;
        hasExportsInProgress: boolean;
    };
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';

const statusClasses: Record<string, string> = {
    completed: 'bg-[var(--cp-success-soft)] text-[var(--cp-text)] border-[var(--cp-success)]',
    failed: 'bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)] border-[var(--cp-danger)]',
};

export default function ReportsIndex({
    isAdmin,
    retentionDays,
    terms,
    sections,
    students,
    schoolClasses,
    reportExports,
}: ReportsIndexProps) {
    const { errors, flash } = usePage<ReportsIndexProps>().props;

    const reportCardForm = useForm({
        type: 'report_card',
        term_id: terms[0] ? String(terms[0].id) : '',
        section_id: '',
        student_id: '',
    });
    const attendanceForm = useForm({
        type: 'attendance_summary',
        school_class_id: schoolClasses[0] ? String(schoolClasses[0].id) : '',
        date_from: '',
        date_to: '',
    });

    useEffect(() => {
        if (!reportExports.hasExportsInProgress) {
            return;
        }
        const interval = setInterval(() => {
            router.reload({ only: ['reportExports'] });
        }, 2000);
        return () => clearInterval(interval);
    }, [reportExports.hasExportsInProgress]);

    const errorList = Object.values(errors);
    const { data: exports, currentPage, lastPage } = reportExports;

    return (
        <AppLayout title="Reports">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        Reports
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Report cards and attendance summaries are generated in the background and
                        kept for {retentionDays} days.
                    </p>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]"
                    >
                        {flash.status}
                    </div>
                )}

                {errorList.length > 0 && (
                    <div
                        role="alert"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]"
                    >
                        <ul className="list-disc space-y-1 pl-5">
                            {errorList.map((error, i) => (
                                <li key={i}>{error}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section className={cardClass} aria-labelledby="report-card-heading">
                        <h2
                            id="report-card-heading"
                            className="text-base font-semibold text-[var(--cp-text)]"
                        >
                            Report cards
                        </h2>
                        <p className="mt-1 text-xs text-[var(--cp-text-muted)]">
                            Published grades per subject plus term attendance, one page per student.
                            {!isAdmin && ' Available for sections you advise.'}
                        </p>

                        {sections.length === 0 && students.length === 0 ? (
                            <p className="mt-4 text-sm text-[var(--cp-text-muted)]">
                                {isAdmin
                                    ? 'Create a section first to generate report cards.'
                                    : 'You are not the adviser of any section yet.'}
                            </p>
                        ) : terms.length === 0 ? (
                            <p className="mt-4 text-sm text-[var(--cp-text-muted)]">
                                No terms have been set up yet.
                            </p>
                        ) : (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    reportCardForm.transform((data) => ({
                                        ...data,
                                        section_id: data.section_id || null,
                                        student_id: data.student_id || null,
                                    }));
                                    reportCardForm.post('/reports', {
                                        preserveScroll: true,
                                    });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <Field label="Term" htmlFor="rc_term" error={errors.term_id}>
                                    <select
                                        id="rc_term"
                                        value={reportCardForm.data.term_id}
                                        onChange={(e) =>
                                            reportCardForm.setData('term_id', e.target.value)
                                        }
                                        required
                                        className={inputClass}
                                    >
                                        {terms.map((term) => (
                                            <option key={term.id} value={term.id}>
                                                {term.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    label="Whole section"
                                    htmlFor="rc_section"
                                    error={errors.section_id}
                                >
                                    <select
                                        id="rc_section"
                                        value={reportCardForm.data.section_id}
                                        onChange={(e) =>
                                            reportCardForm.setData('section_id', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        <option value="">— Select a section —</option>
                                        {sections.map((section) => (
                                            <option key={section.id} value={section.id}>
                                                {section.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    label="Or a single student"
                                    htmlFor="rc_student"
                                    error={errors.student_id}
                                    hint="Choosing a student overrides the section."
                                >
                                    <select
                                        id="rc_student"
                                        value={reportCardForm.data.student_id}
                                        onChange={(e) =>
                                            reportCardForm.setData('student_id', e.target.value)
                                        }
                                        aria-describedby="rc_student_help"
                                        className={inputClass}
                                    >
                                        <option value="">— All students in the section —</option>
                                        {students.map((student) => (
                                            <option key={student.id} value={student.id}>
                                                {student.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <button
                                    type="submit"
                                    disabled={reportCardForm.processing}
                                    className={submitClass}
                                >
                                    Generate Report Cards
                                </button>
                            </form>
                        )}
                    </section>

                    <section className={cardClass} aria-labelledby="attendance-summary-heading">
                        <h2
                            id="attendance-summary-heading"
                            className="text-base font-semibold text-[var(--cp-text)]"
                        >
                            Attendance summary
                        </h2>
                        <p className="mt-1 text-xs text-[var(--cp-text-muted)]">
                            Present, late, absent and excused counts per student for one class.
                        </p>

                        {schoolClasses.length === 0 ? (
                            <p className="mt-4 text-sm text-[var(--cp-text-muted)]">
                                {isAdmin
                                    ? 'No classes have been scheduled yet.'
                                    : 'You have no assigned classes yet.'}
                            </p>
                        ) : (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    attendanceForm.transform((data) => ({
                                        ...data,
                                        date_from: data.date_from || null,
                                        date_to: data.date_to || null,
                                    }));
                                    attendanceForm.post('/reports', {
                                        preserveScroll: true,
                                    });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <Field
                                    label="Class"
                                    htmlFor="as_class"
                                    error={errors.school_class_id}
                                >
                                    <select
                                        id="as_class"
                                        value={attendanceForm.data.school_class_id}
                                        onChange={(e) =>
                                            attendanceForm.setData(
                                                'school_class_id',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className={inputClass}
                                    >
                                        {schoolClasses.map((schoolClass) => (
                                            <option key={schoolClass.id} value={schoolClass.id}>
                                                {schoolClass.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <Field
                                        label="From (optional)"
                                        htmlFor="as_from"
                                        error={errors.date_from}
                                    >
                                        <input
                                            id="as_from"
                                            type="date"
                                            value={attendanceForm.data.date_from}
                                            onChange={(e) =>
                                                attendanceForm.setData('date_from', e.target.value)
                                            }
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field
                                        label="To (optional)"
                                        htmlFor="as_to"
                                        error={errors.date_to}
                                    >
                                        <input
                                            id="as_to"
                                            type="date"
                                            value={attendanceForm.data.date_to}
                                            onChange={(e) =>
                                                attendanceForm.setData('date_to', e.target.value)
                                            }
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>
                                <button
                                    type="submit"
                                    disabled={attendanceForm.processing}
                                    className={submitClass}
                                >
                                    Generate Attendance Summary
                                </button>
                            </form>
                        )}
                    </section>
                </div>

                <section className="space-y-3" aria-labelledby="generated-reports-heading">
                    <h2
                        id="generated-reports-heading"
                        className="text-lg font-semibold text-[var(--cp-text)]"
                    >
                        {isAdmin ? 'Generated reports' : 'My generated reports'}
                    </h2>

                    <div className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <caption className="sr-only">Generated reports</caption>
                                <thead className="bg-[var(--cp-surface-muted)] text-left text-xs font-medium text-[var(--cp-text-muted)]">
                                    <tr>
                                        <th scope="col" className="px-4 py-2.5">
                                            Report
                                        </th>
                                        <th scope="col" className="px-4 py-2.5">
                                            Requested
                                        </th>
                                        <th scope="col" className="px-4 py-2.5">
                                            Status
                                        </th>
                                        <th scope="col" className="px-4 py-2.5 text-right">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[var(--cp-border)]">
                                    {exports.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                            >
                                                No reports generated yet.
                                            </td>
                                        </tr>
                                    ) : (
                                        exports.map((reportExport) => (
                                            <tr key={reportExport.id}>
                                                <td className="px-4 py-3">
                                                    <div className="font-medium text-[var(--cp-text)]">
                                                        {reportExport.title}
                                                    </div>
                                                    <div className="text-xs text-[var(--cp-text-muted)]">
                                                        {reportExport.typeLabel}
                                                        {reportExport.dateRange !== null &&
                                                            ` · ${reportExport.dateRange}`}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-[var(--cp-text-muted)]">
                                                    {reportExport.requestedAt}
                                                    <div>by {reportExport.requestedByName}</div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={cn(
                                                            'inline-flex rounded-[var(--cp-radius-sm)] border px-2 py-0.5 text-xs font-medium',
                                                            statusClasses[reportExport.status] ??
                                                                'bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)] border-[var(--cp-border)]',
                                                        )}
                                                    >
                                                        {reportExport.statusLabel}
                                                    </span>
                                                    {reportExport.errorMessage && (
                                                        <div className="mt-1 text-xs text-[var(--cp-danger-text)]">
                                                            {reportExport.errorMessage}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center justify-end gap-2">
                                                        {reportExport.isDownloadable && (
                                                            <a
                                                                href={reportExport.downloadUrl}
                                                                className="rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] px-3 py-1.5 text-xs font-medium text-white hover:bg-[var(--cp-primary-hover)]"
                                                            >
                                                                Download PDF
                                                                <span className="sr-only">
                                                                    : {reportExport.title}
                                                                </span>
                                                            </a>
                                                        )}
                                                        {!reportExport.isInProgress && (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    if (
                                                                        window.confirm(
                                                                            'Delete this report?',
                                                                        )
                                                                    ) {
                                                                        router.delete(
                                                                            `/reports/${reportExport.id}`,
                                                                            {
                                                                                preserveScroll: true,
                                                                            },
                                                                        );
                                                                    }
                                                                }}
                                                                className="cursor-pointer rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1.5 text-xs font-medium hover:bg-[var(--cp-surface-muted)]"
                                                            >
                                                                Delete
                                                                <span className="sr-only">
                                                                    : {reportExport.title}
                                                                </span>
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {lastPage > 1 && (
                        <div className="flex items-center justify-between text-sm">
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
                                            '/reports',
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
                                            '/reports',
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
