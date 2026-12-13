import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface ClassDetail {
    id: number;
    subjectCode: string;
    subjectName: string;
    gradeLevelName: string;
    sectionName: string;
    termName: string;
    schoolYearName: string;
    teacherName: string;
    room: string | null;
}

interface AttendanceSummary {
    present: number;
    late: number;
    absent: number;
    excused: number;
    total: number;
    rate: number | null;
}

interface StudentRow {
    id: number;
    studentNumber: string;
    studentName: string;
    summary: AttendanceSummary;
}

interface StatusOption {
    value: string;
    label: string;
}

interface EntryState {
    status: string;
    remarks: string;
}

type EntriesMap = Record<number, EntryState>;

interface AttendanceIndexProps extends PageProps {
    schoolClass: ClassDetail;
    date: string;
    defaultDate: string;
    notes: string;
    entries: EntriesMap;
    statuses: StatusOption[];
    students: StudentRow[];
}

const inputClass =
    'rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const headerLinkClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';
const tableHeadClass =
    'bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden';

const statusSelectedClasses: Record<string, string> = {
    present: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]',
    late: 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning-text)]',
    absent: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]',
    excused: 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]',
};

function StatusIcon({ value }: { value: string }) {
    const path =
        value === 'present' ? (
            <path
                fillRule="evenodd"
                d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z"
                clipRule="evenodd"
            />
        ) : value === 'late' ? (
            <path
                fillRule="evenodd"
                d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z"
                clipRule="evenodd"
            />
        ) : value === 'absent' ? (
            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
        ) : (
            <path
                fillRule="evenodd"
                d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm4.75 6.75a.75.75 0 0 1 1.5 0v2.546l.943-1.048a.75.75 0 0 1 1.114 1.004l-2.25 2.5a.75.75 0 0 1-1.114 0l-2.25-2.5a.75.75 0 1 1 1.114-1.004l.943 1.048V8.75Z"
                clipRule="evenodd"
            />
        );

    return (
        <svg className="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            {path}
        </svg>
    );
}

export default function AttendanceIndex({
    schoolClass,
    date,
    notes: initialNotes,
    entries: initialEntries,
    statuses,
    students,
}: AttendanceIndexProps) {
    const { errors, flash } = usePage<AttendanceIndexProps>().props;
    const [recordedDate, setRecordedDate] = useState(date);
    const [entries, setEntries] = useState<EntriesMap>(initialEntries);

    const form = useForm<{
        recorded_date: string;
        notes: string;
        entries: EntriesMap;
    }>({
        recorded_date: date,
        notes: initialNotes,
        entries: initialEntries,
    });

    const handleDateChange = (value: string) => {
        setRecordedDate(value);
        form.setData('recorded_date', value);
        router.get(
            `/classes/${schoolClass.id}/attendance`,
            { date: value },
            { preserveScroll: true },
        );
    };

    const updateEntry = (studentId: number, patch: Partial<EntryState>) => {
        const current = entries[studentId] ?? { status: 'present', remarks: '' };
        const next = { ...entries, [studentId]: { ...current, ...patch } };
        setEntries(next);
        form.setData('entries', next);
    };

    const setStatus = (studentId: number, status: string) => {
        updateEntry(studentId, { status });
    };

    const setRemarks = (studentId: number, remarks: string) => {
        updateEntry(studentId, { remarks });
    };

    const markAllPresent = () => {
        const next = Object.fromEntries(
            Object.entries(entries).map(([id, entry]) => [id, { ...entry, status: 'present' }]),
        ) as EntriesMap;
        setEntries(next);
        form.setData('entries', next);
    };

    const save = () => {
        form.transform((data) => ({
            recorded_date: data.recorded_date,
            notes: data.notes,
            entries: data.entries,
        }));
        form.post(`/classes/${schoolClass.id}/attendance`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={`Attendance — ${schoolClass.subjectName}`}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {schoolClass.schoolYearName} · {schoolClass.termName} ·{' '}
                            {schoolClass.gradeLevelName} — {schoolClass.sectionName}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Attendance: {schoolClass.subjectCode} · {schoolClass.subjectName}
                        </h1>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href={`/classes/${schoolClass.id}/gradebook`}
                            className={headerLinkClass}
                        >
                            Gradebook
                        </Link>
                        <Link href={`/classes/${schoolClass.id}`} className={headerLinkClass}>
                            Class Roster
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

                <section className={cardClass}>
                    <div className="flex flex-wrap items-end justify-between gap-4 border-b border-[var(--cp-border)] px-5 py-4">
                        <div className="flex flex-wrap items-end gap-3">
                            <Field
                                label="Session Date"
                                htmlFor="attendance_date"
                                error={errors.recorded_date}
                            >
                                <input
                                    id="attendance_date"
                                    type="date"
                                    value={recordedDate}
                                    onChange={(e) => handleDateChange(e.target.value)}
                                    className={cn(inputClass, 'mt-1')}
                                />
                            </Field>
                            <Field
                                label="Session Notes (optional)"
                                htmlFor="session_notes"
                                error={errors.notes}
                            >
                                <input
                                    id="session_notes"
                                    type="text"
                                    value={form.data.notes}
                                    onChange={(e) => form.setData('notes', e.target.value)}
                                    placeholder="Lab safety quiz, fire drill..."
                                    className={cn(inputClass, 'mt-1 min-w-60')}
                                />
                            </Field>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button type="button" variant="secondary" onClick={markAllPresent}>
                                Mark All Present
                            </Button>
                            <Button type="button" onClick={save} disabled={form.processing}>
                                Save Attendance
                            </Button>
                        </div>
                    </div>

                    {errors.entries && (
                        <p className="border-b border-[var(--cp-border)] px-5 py-2 text-sm text-[var(--cp-danger-text)]">
                            {errors.entries}
                        </p>
                    )}

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className={tableHeadClass}>
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Student</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="px-4 py-2.5 font-medium">Remarks</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {students.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No actively enrolled students in this class yet.
                                        </td>
                                    </tr>
                                ) : (
                                    students.map((student) => {
                                        const entry = entries[student.id] ?? {
                                            status: 'present',
                                            remarks: '',
                                        };
                                        return (
                                            <tr key={student.id}>
                                                <td className="px-4 py-2.5">
                                                    <div className="font-medium text-[var(--cp-text)]">
                                                        {student.studentName}
                                                    </div>
                                                    <div className="font-mono text-xs text-[var(--cp-text-muted)]">
                                                        {student.studentNumber}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <div
                                                        className="flex flex-wrap items-center gap-1.5"
                                                        role="group"
                                                        aria-label={`Attendance status for ${student.studentName}`}
                                                    >
                                                        {statuses.map((status) => {
                                                            const isSelected =
                                                                entry.status === status.value;
                                                            return (
                                                                <button
                                                                    key={status.value}
                                                                    type="button"
                                                                    aria-pressed={isSelected}
                                                                    onClick={() =>
                                                                        setStatus(
                                                                            student.id,
                                                                            status.value,
                                                                        )
                                                                    }
                                                                    className={cn(
                                                                        'inline-flex cursor-pointer items-center gap-1 rounded-[var(--cp-radius-sm)] border px-2.5 py-1 text-xs font-medium',
                                                                        isSelected
                                                                            ? (statusSelectedClasses[
                                                                                  status.value
                                                                              ] ??
                                                                                  'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]')
                                                                            : 'border-[var(--cp-border)] text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]',
                                                                    )}
                                                                >
                                                                    <StatusIcon
                                                                        value={status.value}
                                                                    />
                                                                    <span>{status.label}</span>
                                                                </button>
                                                            );
                                                        })}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <input
                                                        type="text"
                                                        value={entry.remarks}
                                                        onChange={(e) =>
                                                            setRemarks(student.id, e.target.value)
                                                        }
                                                        aria-label={`Remarks for ${student.studentName}`}
                                                        placeholder="Optional note"
                                                        className="w-full min-w-36 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1 text-xs"
                                                    />
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className={cardClass}>
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Term Attendance Summary
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className={tableHeadClass}>
                                <tr>
                                    <th className="px-4 py-2 font-medium">Student</th>
                                    <th className="px-4 py-2 font-medium">Present</th>
                                    <th className="px-4 py-2 font-medium">Late</th>
                                    <th className="px-4 py-2 font-medium">Absent</th>
                                    <th className="px-4 py-2 font-medium">Excused</th>
                                    <th className="px-4 py-2 font-medium">Rate</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {students.map((student) => (
                                    <tr key={student.id}>
                                        <td className="px-4 py-2 font-medium">
                                            {student.studentName}
                                        </td>
                                        <td className="px-4 py-2">{student.summary.present}</td>
                                        <td className="px-4 py-2">{student.summary.late}</td>
                                        <td className="px-4 py-2">{student.summary.absent}</td>
                                        <td className="px-4 py-2">{student.summary.excused}</td>
                                        <td className="px-4 py-2 font-medium">
                                            {student.summary.rate !== null
                                                ? `${student.summary.rate}%`
                                                : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
