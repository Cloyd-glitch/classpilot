import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useEffect } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface StudentOption {
    id: number;
    fullName: string;
    studentNumber: string;
}

interface SelectedStudent extends StudentOption {
    sectionLabel: string;
    statusLabel: string;
}

interface AttendanceSummary {
    present: number;
    late: number;
    absent: number;
    excused: number;
    total: number;
    rate: number | null;
}

interface AttendanceHistoryItem {
    dateLabel: string;
    classLabel: string;
    status: string;
    statusLabel: string;
    remarks: string | null;
}

interface ClassCard {
    subjectCode: string;
    subjectName: string;
    termName: string;
    teacherName: string;
    room: string | null;
    statusLabel: string;
    percentage: number | null;
    percentageLabel: string | null;
    letterGrade: string | null;
    categories: { name: string; weightLabel: string; percentageLabel: string | null }[];
    assessments: AssessmentRow[];
}

interface AssessmentRow {
    title: string;
    categoryName: string;
    dueDateLabel: string;
    maxPointsLabel: string;
    score: {
        isExcused: boolean;
        pointsEarnedLabel: string | null;
        remarks: string | null;
    } | null;
}

function ScoreCell({ row }: { row: AssessmentRow }) {
    if (row.score?.isExcused) {
        return (
            <span className="inline-flex rounded bg-[var(--cp-primary-soft)] px-2 py-0.5 font-sans font-medium text-[var(--cp-primary-text)]">
                Excused
            </span>
        );
    }

    if (row.score?.pointsEarnedLabel) {
        return (
            <>
                <span className="font-semibold text-[var(--cp-text)]">
                    {row.score.pointsEarnedLabel}
                </span>
                <span className="text-[var(--cp-text-muted)]"> / {row.maxPointsLabel}</span>
            </>
        );
    }

    return <span className="font-sans text-[var(--cp-text-muted)]">Not graded</span>;
}

interface GuardianItem {
    fullName: string;
    relationshipLabel: string;
    email: string | null;
    phone: string | null;
}

interface PortalData {
    attendanceSummary: AttendanceSummary;
    attendanceHistory: AttendanceHistoryItem[];
    classCards: ClassCard[];
    guardians: GuardianItem[];
}

interface ReportExportItem {
    id: number;
    title: string;
    typeLabel: string;
    dateRange: string | null;
    requestedAt: string;
    status: string;
    statusLabel: string;
    isInProgress: boolean;
    isCompleted: boolean;
    errorMessage: string | null;
    isDownloadable: boolean;
    downloadUrl: string;
}

interface PortalIndexProps extends PageProps {
    isParent: boolean;
    students: StudentOption[];
    selectedStudent: SelectedStudent | null;
    reportCardTerms: { id: number; label: string }[];
    portalData: PortalData | null;
    reportExports: {
        data: ReportExportItem[];
        currentPage: number;
        lastPage: number;
        hasExportsInProgress: boolean;
    } | null;
}

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden';
const navButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';

const attendanceBadgeClasses: Record<string, string> = {
    present: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]',
    late: 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning-text)]',
    absent: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]',
    excused: 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]',
};

const exportStatusClasses: Record<string, string> = {
    completed: 'bg-[var(--cp-success-soft)] text-[var(--cp-text)] border-[var(--cp-success)]',
    failed: 'bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)] border-[var(--cp-danger)]',
};

const summaryCards = [
    { key: 'present', label: 'Present', valueClass: 'text-[var(--cp-success-text)]' },
    { key: 'late', label: 'Late', valueClass: 'text-[var(--cp-warning-text)]' },
    { key: 'absent', label: 'Absent', valueClass: 'text-[var(--cp-danger-text)]' },
    { key: 'excused', label: 'Excused', valueClass: 'text-[var(--cp-primary-text)]' },
] as const;

export default function PortalIndex({
    isParent,
    students,
    selectedStudent,
    reportCardTerms,
    portalData,
    reportExports,
}: PortalIndexProps) {
    const { errors, flash } = usePage<PortalIndexProps>().props;
    const portalHeading = isParent ? 'Family Portal' : 'My Student Portal';

    const reportCardForm = useForm({
        student_id: selectedStudent ? String(selectedStudent.id) : '',
        term_id: reportCardTerms[0] ? String(reportCardTerms[0].id) : '',
    });

    useEffect(() => {
        if (!reportExports?.hasExportsInProgress) {
            return;
        }
        const interval = setInterval(() => {
            router.reload({ only: ['reportExports'] });
        }, 2000);
        return () => clearInterval(interval);
    }, [reportExports?.hasExportsInProgress]);

    const selectStudent = (studentId: number) => {
        router.get('/portal', { student_id: studentId }, { preserveState: false });
    };

    const goToExportsPage = (page: number) => {
        router.get(
            '/portal',
            {
                student_id: selectedStudent?.id,
                page,
            },
            { preserveState: false, only: ['reportExports', 'selectedStudent'] },
        );
    };

    const generateReportCard = () => {
        reportCardForm.post('/portal/report-cards', {
            preserveScroll: true,
            preserveState: false,
        });
    };

    const deleteExport = (id: number) => {
        if (!window.confirm('Delete this report?')) {
            return;
        }
        router.delete(`/reports/${id}`, {
            preserveScroll: true,
            only: ['reportExports'],
        });
    };

    return (
        <AppLayout title={portalHeading}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                                {portalHeading}
                            </h1>
                            <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--cp-primary-text)]">
                                Read-Only
                            </span>
                        </div>
                        {selectedStudent && (
                            <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                                {selectedStudent.fullName} &middot; ID{' '}
                                <span className="font-mono">{selectedStudent.studentNumber}</span>{' '}
                                &middot; {selectedStudent.sectionLabel} &middot; Status:{' '}
                                {selectedStudent.statusLabel}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link href="/calendar" className={navButtonClass}>
                            School Calendar
                        </Link>
                        <Link href="/announcements" className={navButtonClass}>
                            Announcements
                        </Link>
                    </div>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]"
                    >
                        {flash.status}
                    </div>
                )}
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]"
                    >
                        {Object.values(errors).map((message) => (
                            <p key={message}>{message}</p>
                        ))}
                    </div>
                )}

                {isParent && students.length > 1 && (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                        <div className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            Linked Children
                        </div>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {students.map((child) => {
                                const isActive =
                                    selectedStudent !== null && child.id === selectedStudent.id;
                                return (
                                    <button
                                        key={child.id}
                                        type="button"
                                        onClick={() => selectStudent(child.id)}
                                        className={cn(
                                            'cursor-pointer rounded-[var(--cp-radius-sm)] border px-3.5 py-2 text-sm font-medium',
                                            isActive
                                                ? 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]'
                                                : 'border-[var(--cp-border)] bg-[var(--cp-bg)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]',
                                        )}
                                    >
                                        {child.fullName}
                                        <span className="ml-1 font-mono text-xs opacity-75">
                                            ({child.studentNumber})
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </section>
                )}

                {portalData === null ? (
                    <div className="space-y-2 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8 text-center">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            No student profile linked yet
                        </h2>
                        <p className="text-sm text-[var(--cp-text-muted)]">
                            Your account is active, but a student record has not been linked yet.
                            Please contact your school office.
                        </p>
                    </div>
                ) : (
                    <>
                        <section className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                            {summaryCards.map((card) => (
                                <div
                                    key={card.key}
                                    className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4"
                                >
                                    <div className="text-xs text-[var(--cp-text-muted)]">
                                        {card.label}
                                    </div>
                                    <div
                                        className={cn(
                                            'mt-1 text-lg font-semibold',
                                            card.valueClass,
                                        )}
                                    >
                                        {portalData.attendanceSummary[card.key]}
                                    </div>
                                </div>
                            ))}
                            <div className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                                <div className="text-xs text-[var(--cp-text-muted)]">
                                    Attendance Rate
                                </div>
                                <div className="mt-1 text-lg font-semibold text-[var(--cp-text)]">
                                    {portalData.attendanceSummary.rate !== null
                                        ? `${portalData.attendanceSummary.rate}%`
                                        : '—'}
                                </div>
                            </div>
                        </section>

                        <section className="space-y-4">
                            <div>
                                <h2 className="text-lg font-semibold text-[var(--cp-text)]">
                                    Enrolled Classes &amp; Grades
                                </h2>
                                <p className="text-xs text-[var(--cp-text-muted)]">
                                    Term averages include published assessments only.
                                </p>
                            </div>

                            {portalData.classCards.length === 0 ? (
                                <div className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No class enrollments recorded yet.
                                </div>
                            ) : (
                                portalData.classCards.map((card, cardIndex) => (
                                    <div key={cardIndex} className={cardClass}>
                                        <div className="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--cp-border)] px-5 py-4">
                                            <div>
                                                <h3 className="text-base font-semibold text-[var(--cp-text)]">
                                                    {card.subjectCode} · {card.subjectName}
                                                </h3>
                                                <p className="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                                                    {card.termName} &middot; Teacher:{' '}
                                                    {card.teacherName}
                                                    {card.room ? ` · Room ${card.room}` : ''}{' '}
                                                    &middot; {card.statusLabel}
                                                </p>
                                            </div>

                                            <div className="text-right">
                                                <div className="text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                                    Current Term Grade
                                                </div>
                                                <div className="text-lg font-semibold text-[var(--cp-text)]">
                                                    {card.percentageLabel !== null ? (
                                                        <>
                                                            {card.percentageLabel}
                                                            <span className="ml-1 inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2 py-0.5 text-xs font-semibold text-[var(--cp-primary-text)]">
                                                                {card.letterGrade}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        <span className="text-sm font-normal text-[var(--cp-text-muted)]">
                                                            No graded work yet
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </div>

                                        {card.categories.length > 0 && (
                                            <div className="flex flex-wrap gap-2 border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-5 py-2.5">
                                                {card.categories.map((category) => (
                                                    <span
                                                        key={category.name}
                                                        className="inline-flex items-center gap-1.5 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] px-2.5 py-1 text-xs text-[var(--cp-text)]"
                                                    >
                                                        <span className="font-medium">
                                                            {category.name}
                                                        </span>
                                                        <span className="text-[var(--cp-text-muted)]">
                                                            ({category.weightLabel}%):
                                                        </span>
                                                        <span className="font-semibold">
                                                            {category.percentageLabel ?? '—'}
                                                        </span>
                                                    </span>
                                                ))}
                                            </div>
                                        )}

                                        <div className="overflow-x-auto">
                                            <table className="w-full text-left text-sm">
                                                <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)]/60 text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                                    <tr>
                                                        <th className="px-4 py-2 font-medium">
                                                            Assessment
                                                        </th>
                                                        <th className="px-4 py-2 font-medium">
                                                            Category
                                                        </th>
                                                        <th className="px-4 py-2 font-medium">
                                                            Due Date
                                                        </th>
                                                        <th className="px-4 py-2 text-right font-medium">
                                                            Score
                                                        </th>
                                                        <th className="px-4 py-2 font-medium">
                                                            Remarks
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-[var(--cp-border)]">
                                                    {card.assessments.length === 0 ? (
                                                        <tr>
                                                            <td
                                                                colSpan={5}
                                                                className="px-4 py-4 text-center text-xs text-[var(--cp-text-muted)]"
                                                            >
                                                                No published assessments for this
                                                                class yet.
                                                            </td>
                                                        </tr>
                                                    ) : (
                                                        card.assessments.map((row, rowIndex) => (
                                                            <tr key={rowIndex}>
                                                                <td className="px-4 py-2 font-medium text-[var(--cp-text)]">
                                                                    {row.title}
                                                                </td>
                                                                <td className="px-4 py-2 text-[var(--cp-text-muted)]">
                                                                    {row.categoryName}
                                                                </td>
                                                                <td className="px-4 py-2 text-xs text-[var(--cp-text-muted)]">
                                                                    {row.dueDateLabel}
                                                                </td>
                                                                <td className="px-4 py-2 text-right font-mono text-xs">
                                                                    <ScoreCell row={row} />
                                                                </td>
                                                                <td className="px-4 py-2 text-xs text-[var(--cp-text-muted)]">
                                                                    {row.score?.remarks ?? '—'}
                                                                </td>
                                                            </tr>
                                                        ))
                                                    )}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                ))
                            )}
                        </section>

                        <section
                            className="space-y-4"
                            aria-labelledby="portal-report-cards-heading"
                        >
                            <div className="flex flex-wrap items-end justify-between gap-4">
                                <div>
                                    <h2
                                        id="portal-report-cards-heading"
                                        className="text-lg font-semibold text-[var(--cp-text)]"
                                    >
                                        Report Cards
                                    </h2>
                                    <p className="mt-1 text-xs text-[var(--cp-text-muted)]">
                                        Download a PDF of published grades and attendance for a
                                        term.
                                    </p>
                                </div>
                                {reportCardTerms.length > 0 && (
                                    <form
                                        className="flex flex-wrap items-end gap-2"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            generateReportCard();
                                        }}
                                    >
                                        <Field label="Term" htmlFor="portal_report_term">
                                            <select
                                                id="portal_report_term"
                                                required
                                                value={reportCardForm.data.term_id}
                                                onChange={(e) =>
                                                    reportCardForm.setData(
                                                        'term_id',
                                                        e.target.value,
                                                    )
                                                }
                                                className="mt-1 block rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm"
                                            >
                                                {reportCardTerms.map((term) => (
                                                    <option key={term.id} value={term.id}>
                                                        {term.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <button type="submit" className={submitClass}>
                                            Generate Report Card
                                        </button>
                                    </form>
                                )}
                            </div>
                            {errors.term_id && (
                                <p role="alert" className="text-xs text-[var(--cp-danger-text)]">
                                    {errors.term_id}
                                </p>
                            )}

                            {reportExports !== null && (
                                <div>
                                    <div className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full text-sm">
                                                <caption className="sr-only">
                                                    Generated reports
                                                </caption>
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
                                                        <th
                                                            scope="col"
                                                            className="px-4 py-2.5 text-right"
                                                        >
                                                            Actions
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-[var(--cp-border)]">
                                                    {reportExports.data.length === 0 ? (
                                                        <tr>
                                                            <td
                                                                colSpan={4}
                                                                className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                                            >
                                                                No reports generated yet.
                                                            </td>
                                                        </tr>
                                                    ) : (
                                                        reportExports.data.map((reportExport) => (
                                                            <tr key={reportExport.id}>
                                                                <td className="px-4 py-3">
                                                                    <div className="font-medium text-[var(--cp-text)]">
                                                                        {reportExport.title}
                                                                    </div>
                                                                    <div className="text-xs text-[var(--cp-text-muted)]">
                                                                        {reportExport.typeLabel}
                                                                        {reportExport.dateRange
                                                                            ? ` · ${reportExport.dateRange}`
                                                                            : ''}
                                                                    </div>
                                                                </td>
                                                                <td className="px-4 py-3 text-xs text-[var(--cp-text-muted)]">
                                                                    {reportExport.requestedAt}
                                                                </td>
                                                                <td className="px-4 py-3">
                                                                    <span
                                                                        className={cn(
                                                                            'inline-flex rounded-[var(--cp-radius-sm)] border px-2 py-0.5 text-xs font-medium',
                                                                            exportStatusClasses[
                                                                                reportExport.status
                                                                            ] ??
                                                                                'bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)] border-[var(--cp-border)]',
                                                                        )}
                                                                    >
                                                                        {reportExport.statusLabel}
                                                                    </span>
                                                                    {reportExport.errorMessage && (
                                                                        <div className="mt-1 text-xs text-[var(--cp-danger-text)]">
                                                                            {
                                                                                reportExport.errorMessage
                                                                            }
                                                                        </div>
                                                                    )}
                                                                </td>
                                                                <td className="px-4 py-3">
                                                                    <div className="flex items-center justify-end gap-2">
                                                                        {reportExport.isDownloadable && (
                                                                            <a
                                                                                href={
                                                                                    reportExport.downloadUrl
                                                                                }
                                                                                className="rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] px-3 py-1.5 text-xs font-medium text-white hover:bg-[var(--cp-primary-hover)]"
                                                                            >
                                                                                Download PDF
                                                                                <span className="sr-only">
                                                                                    :{' '}
                                                                                    {
                                                                                        reportExport.title
                                                                                    }
                                                                                </span>
                                                                            </a>
                                                                        )}
                                                                        {!reportExport.isInProgress && (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() =>
                                                                                    deleteExport(
                                                                                        reportExport.id,
                                                                                    )
                                                                                }
                                                                                className="cursor-pointer rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1.5 text-xs font-medium hover:bg-[var(--cp-surface-muted)]"
                                                                            >
                                                                                Delete
                                                                                <span className="sr-only">
                                                                                    :{' '}
                                                                                    {
                                                                                        reportExport.title
                                                                                    }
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

                                    {reportExports.lastPage > 1 && (
                                        <div className="mt-3 flex items-center justify-between text-sm">
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                disabled={reportExports.currentPage <= 1}
                                                onClick={() =>
                                                    goToExportsPage(reportExports.currentPage - 1)
                                                }
                                            >
                                                Previous
                                            </Button>
                                            <span className="text-xs text-[var(--cp-text-muted)]">
                                                Page {reportExports.currentPage} of{' '}
                                                {reportExports.lastPage}
                                            </span>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                disabled={
                                                    reportExports.currentPage >=
                                                    reportExports.lastPage
                                                }
                                                onClick={() =>
                                                    goToExportsPage(reportExports.currentPage + 1)
                                                }
                                            >
                                                Next
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            )}
                        </section>

                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                            <section
                                className={cn(cardClass, 'lg:col-span-2')}
                                aria-labelledby="portal-attendance-heading"
                            >
                                <div className="border-b border-[var(--cp-border)] px-5 py-4">
                                    <h2
                                        id="portal-attendance-heading"
                                        className="text-base font-semibold text-[var(--cp-text)]"
                                    >
                                        Recent Attendance Log
                                    </h2>
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                            <tr>
                                                <th className="px-4 py-2 font-medium">Date</th>
                                                <th className="px-4 py-2 font-medium">Class</th>
                                                <th className="px-4 py-2 font-medium">Status</th>
                                                <th className="px-4 py-2 font-medium">Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[var(--cp-border)]">
                                            {portalData.attendanceHistory.length === 0 ? (
                                                <tr>
                                                    <td
                                                        colSpan={4}
                                                        className="px-4 py-6 text-center text-xs text-[var(--cp-text-muted)]"
                                                    >
                                                        No attendance records yet.
                                                    </td>
                                                </tr>
                                            ) : (
                                                portalData.attendanceHistory.map(
                                                    (record, recordIndex) => (
                                                        <tr key={recordIndex}>
                                                            <td className="whitespace-nowrap px-4 py-2 text-xs text-[var(--cp-text-muted)]">
                                                                {record.dateLabel}
                                                            </td>
                                                            <td className="px-4 py-2 font-medium text-[var(--cp-text)]">
                                                                {record.classLabel}
                                                            </td>
                                                            <td className="px-4 py-2">
                                                                <span
                                                                    className={cn(
                                                                        'inline-flex items-center gap-1.5 rounded-[var(--cp-radius-sm)] border px-2.5 py-0.5 text-xs font-medium',
                                                                        attendanceBadgeClasses[
                                                                            record.status
                                                                        ] ??
                                                                            attendanceBadgeClasses.present,
                                                                    )}
                                                                >
                                                                    {record.statusLabel}
                                                                </span>
                                                            </td>
                                                            <td className="px-4 py-2 text-xs text-[var(--cp-text-muted)]">
                                                                {record.remarks ?? '—'}
                                                            </td>
                                                        </tr>
                                                    ),
                                                )
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <section
                                className={cn(cardClass, 'rounded-[var(--cp-radius-md)]')}
                                aria-labelledby="portal-guardians-heading"
                            >
                                <div className="border-b border-[var(--cp-border)] px-5 py-4">
                                    <h2
                                        id="portal-guardians-heading"
                                        className="text-base font-semibold text-[var(--cp-text)]"
                                    >
                                        Linked Guardians
                                    </h2>
                                </div>
                                <div className="divide-y divide-[var(--cp-border)]">
                                    {portalData.guardians.length === 0 ? (
                                        <p className="px-5 py-4 text-xs text-[var(--cp-text-muted)]">
                                            No guardians linked.
                                        </p>
                                    ) : (
                                        portalData.guardians.map((guardian, index) => (
                                            <div key={index} className="space-y-0.5 px-5 py-3">
                                                <div className="text-sm font-medium text-[var(--cp-text)]">
                                                    {guardian.fullName}
                                                    <span className="ml-1 text-xs text-[var(--cp-text-muted)]">
                                                        {' '}
                                                        ({guardian.relationshipLabel})
                                                    </span>
                                                </div>
                                                <div className="text-xs text-[var(--cp-text-muted)]">
                                                    {guardian.email ?? 'No email'}
                                                </div>
                                                {guardian.phone && (
                                                    <div className="text-xs text-[var(--cp-text-muted)]">
                                                        {guardian.phone}
                                                    </div>
                                                )}
                                            </div>
                                        ))
                                    )}
                                </div>
                            </section>
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
