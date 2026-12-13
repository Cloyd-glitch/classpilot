import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface EnrollmentItem {
    id: number;
    studentId: number;
    studentNumber: string;
    studentName: string;
    sectionName: string | null;
    status: string;
    statusLabel: string;
    canDrop: boolean;
}

interface StudentOption {
    id: number;
    label: string;
}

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

interface ClassShowProps extends PageProps {
    schoolClass: ClassDetail;
    enrollments: EnrollmentItem[];
    availableStudents: StudentOption[];
    canManageAttendance: boolean;
    canManageGradebook: boolean;
    canCreateEnrollment: boolean;
}

const selectClass =
    'flex h-9 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const headerLinkClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';
const dangerButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

export default function ClassShow({
    schoolClass,
    enrollments,
    availableStudents,
    canManageAttendance,
    canManageGradebook,
    canCreateEnrollment,
}: ClassShowProps) {
    const { errors, flash } = usePage<ClassShowProps>().props;
    const classId = schoolClass.id;

    const enrollForm = useForm({ student_id: '' });

    function submitEnrollment(e: React.FormEvent) {
        e.preventDefault();
        enrollForm.post(`/classes/${classId}/enrollments`, { preserveScroll: true });
    }

    function syncSectionRoster() {
        router.post(`/classes/${classId}/enrollments/sync-section`, {}, { preserveScroll: true });
    }

    function dropEnrollment(enrollmentId: number) {
        router.visit(`/classes/${classId}/enrollments/${enrollmentId}/drop`, {
            method: 'patch',
            preserveScroll: true,
        });
    }

    return (
        <AppLayout title={schoolClass.subjectName}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {schoolClass.schoolYearName} · {schoolClass.termName}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            {schoolClass.subjectCode} · {schoolClass.subjectName}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {schoolClass.gradeLevelName} — {schoolClass.sectionName} · Teacher:{' '}
                            {schoolClass.teacherName}
                            {schoolClass.room ? ` · Room ${schoolClass.room}` : ''}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {canManageAttendance && (
                            <a href={`/classes/${classId}/attendance`} className={headerLinkClass}>
                                Attendance
                            </a>
                        )}
                        {canManageGradebook && (
                            <a href={`/classes/${classId}/gradebook`} className={headerLinkClass}>
                                Gradebook
                            </a>
                        )}
                        <a href={`/classes/${classId}/quizzes`} className={headerLinkClass}>
                            Quizzes
                        </a>
                        <a href={`/classes/${classId}/essay-review`} className={headerLinkClass}>
                            Essay Review
                        </a>
                        {canCreateEnrollment && (
                            <Button type="button" onClick={syncSectionRoster}>
                                Enroll Section Roster
                            </Button>
                        )}
                        <Link href="/classes" className={headerLinkClass}>
                            Back to Classes
                        </Link>
                    </div>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm text-[var(--cp-success-text)]"
                    >
                        {flash.status}
                    </div>
                )}

                {canCreateEnrollment && availableStudents.length > 0 && (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Enroll individual student
                        </h2>
                        <form
                            onSubmit={submitEnrollment}
                            className="mt-3 flex flex-wrap items-end gap-3"
                        >
                            <div className="min-w-60 flex-1">
                                <Field
                                    label="Student"
                                    htmlFor="enroll_student_id"
                                    error={enrollForm.errors.student_id}
                                >
                                    <select
                                        id="enroll_student_id"
                                        className={selectClass}
                                        value={enrollForm.data.student_id}
                                        onChange={(e) =>
                                            enrollForm.setData('student_id', e.target.value)
                                        }
                                        required
                                    >
                                        <option value="">Select active student...</option>
                                        {availableStudents.map((student) => (
                                            <option key={student.id} value={student.id}>
                                                {student.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <Button
                                type="submit"
                                variant="secondary"
                                disabled={enrollForm.processing}
                            >
                                Enroll Student
                            </Button>
                        </form>
                    </section>
                )}

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Class Roster ({enrollments.length})
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Student ID</th>
                                    <th className="px-4 py-2.5 font-medium">Name</th>
                                    <th className="px-4 py-2.5 font-medium">Section</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {enrollments.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No students enrolled in this class yet.
                                        </td>
                                    </tr>
                                ) : (
                                    enrollments.map((enrollment) => (
                                        <tr key={enrollment.id}>
                                            <td className="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">
                                                {enrollment.studentNumber}
                                            </td>
                                            <td className="px-4 py-2.5 font-medium">
                                                <a
                                                    href={`/students/${enrollment.studentId}`}
                                                    className="text-[var(--cp-primary-text)] hover:underline"
                                                >
                                                    {enrollment.studentName}
                                                </a>
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {enrollment.sectionName ?? '—'}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text)]">
                                                {enrollment.statusLabel}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                {enrollment.canDrop && (
                                                    <button
                                                        type="button"
                                                        className={dangerButtonClass}
                                                        onClick={() =>
                                                            dropEnrollment(enrollment.id)
                                                        }
                                                    >
                                                        Drop
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className={cn(
                            'rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]',
                        )}
                    >
                        <ul className="list-disc space-y-1 pl-5">
                            {Object.values(errors).map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
