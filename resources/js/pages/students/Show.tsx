import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface StudentDetail {
    id: number;
    studentNumber: string;
    fullName: string;
    firstName: string;
    lastName: string;
    email: string | null;
    status: string;
    statusLabel: string;
    sectionId: number | null;
    sectionLabel: string;
}

interface AttendanceSummary {
    present: number;
    late: number;
    absent: number;
    excused: number;
    total: number;
    rate: number | null;
}

interface GuardianItem {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    relationship: string | null;
    relationshipLabel: string | null;
}

interface EnrollmentItem {
    id: number;
    subjectCode: string;
    subjectName: string;
    termName: string;
    teacherName: string;
    statusLabel: string;
    percentage: number | null;
    letterGrade: string | null;
}

interface OptionItem {
    id: number;
    label: string;
}

interface EnumOption {
    value: string;
    label: string;
}

interface StudentShowProps extends PageProps {
    student: StudentDetail;
    attendanceSummary: AttendanceSummary;
    guardians: GuardianItem[];
    enrollments: EnrollmentItem[];
    sections: OptionItem[];
    statuses: EnumOption[];
    relationships: EnumOption[];
    canUpdate: boolean;
    canDelete: boolean;
}

const selectClass =
    'flex h-9 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4';
const sectionClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]';
const dangerButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

function SummaryCard({ label, value, tone }: { label: string; value: string; tone?: string }) {
    return (
        <div className={cardClass}>
            <div className="text-xs text-[var(--cp-text-muted)]">{label}</div>
            <div className={cn('mt-1 text-lg font-semibold', tone ?? 'text-[var(--cp-text)]')}>
                {value}
            </div>
        </div>
    );
}

export default function StudentShow({
    student,
    attendanceSummary,
    guardians,
    enrollments,
    sections,
    statuses,
    relationships,
    canUpdate,
    canDelete,
}: StudentShowProps) {
    const { errors, flash } = usePage<StudentShowProps>().props;
    const studentId = student.id;

    const editForm = useForm({
        student_number: student.studentNumber,
        status: student.status,
        first_name: student.firstName,
        last_name: student.lastName,
        email: student.email ?? '',
        section_id: student.sectionId ? String(student.sectionId) : '',
    });

    const guardianForm = useForm({
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        relationship: 'guardian',
        is_primary: false,
    });

    function submitEdit(e: React.FormEvent) {
        e.preventDefault();
        editForm.patch(`/students/${studentId}`, { preserveScroll: true });
    }

    function submitGuardian(e: React.FormEvent) {
        e.preventDefault();
        guardianForm.post(`/students/${studentId}/guardians`, {
            preserveScroll: true,
            onSuccess: () => guardianForm.reset(),
        });
    }

    function unlinkGuardian(guardianId: number) {
        router.delete(`/students/${studentId}/guardians/${guardianId}`, {
            preserveScroll: true,
        });
    }

    function archiveStudent() {
        router.delete(`/students/${studentId}`);
    }

    return (
        <AppLayout title={student.fullName}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="font-mono text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {student.studentNumber}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            {student.fullName}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            Status: {student.statusLabel} · Section: {student.sectionLabel}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href="/students"
                            className="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]"
                        >
                            Back to Students
                        </Link>
                        {canDelete && (
                            <button
                                type="button"
                                onClick={archiveStudent}
                                className="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer"
                            >
                                Archive Student
                            </button>
                        )}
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

                <section className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <SummaryCard
                        label="Present"
                        value={String(attendanceSummary.present)}
                        tone="text-[var(--cp-success-text)]"
                    />
                    <SummaryCard
                        label="Late"
                        value={String(attendanceSummary.late)}
                        tone="text-[var(--cp-warning-text)]"
                    />
                    <SummaryCard
                        label="Absent"
                        value={String(attendanceSummary.absent)}
                        tone="text-[var(--cp-danger-text)]"
                    />
                    <SummaryCard
                        label="Excused"
                        value={String(attendanceSummary.excused)}
                        tone="text-[var(--cp-primary-text)]"
                    />
                    <SummaryCard
                        label="Attendance Rate"
                        value={attendanceSummary.rate !== null ? `${attendanceSummary.rate}%` : '—'}
                    />
                </section>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {canUpdate && (
                        <section className={cn(sectionClass, 'p-5')}>
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Student details
                            </h2>
                            <form
                                onSubmit={submitEdit}
                                className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2"
                            >
                                <Field
                                    label="Student ID"
                                    htmlFor="edit_number"
                                    error={editForm.errors.student_number}
                                >
                                    <Input
                                        id="edit_number"
                                        value={editForm.data.student_number}
                                        onChange={(e) =>
                                            editForm.setData('student_number', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Status"
                                    htmlFor="edit_status"
                                    error={editForm.errors.status}
                                >
                                    <select
                                        id="edit_status"
                                        className={selectClass}
                                        value={editForm.data.status}
                                        onChange={(e) => editForm.setData('status', e.target.value)}
                                    >
                                        {statuses.map((status) => (
                                            <option key={status.value} value={status.value}>
                                                {status.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    label="First name"
                                    htmlFor="edit_first"
                                    error={editForm.errors.first_name}
                                >
                                    <Input
                                        id="edit_first"
                                        value={editForm.data.first_name}
                                        onChange={(e) =>
                                            editForm.setData('first_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Last name"
                                    htmlFor="edit_last"
                                    error={editForm.errors.last_name}
                                >
                                    <Input
                                        id="edit_last"
                                        value={editForm.data.last_name}
                                        onChange={(e) =>
                                            editForm.setData('last_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Email"
                                    htmlFor="edit_email"
                                    error={editForm.errors.email}
                                >
                                    <Input
                                        id="edit_email"
                                        type="email"
                                        value={editForm.data.email}
                                        onChange={(e) => editForm.setData('email', e.target.value)}
                                    />
                                </Field>
                                <Field label="Section" htmlFor="edit_section">
                                    <select
                                        id="edit_section"
                                        className={selectClass}
                                        value={editForm.data.section_id}
                                        onChange={(e) =>
                                            editForm.setData('section_id', e.target.value)
                                        }
                                    >
                                        <option value="">Unassigned</option>
                                        {sections.map((section) => (
                                            <option key={section.id} value={section.id}>
                                                {section.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <div className="pt-2 sm:col-span-2">
                                    <Button type="submit" disabled={editForm.processing}>
                                        Save Changes
                                    </Button>
                                </div>
                            </form>
                        </section>
                    )}

                    <section className={cn(sectionClass, 'overflow-hidden')}>
                        <div className="border-b border-[var(--cp-border)] px-5 py-4">
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Guardians ({guardians.length})
                            </h2>
                        </div>
                        <div className="divide-y divide-[var(--cp-border)]">
                            {guardians.length === 0 ? (
                                <div className="px-5 py-4 text-sm text-[var(--cp-text-muted)]">
                                    No guardians linked.
                                </div>
                            ) : (
                                guardians.map((guardian) => (
                                    <div
                                        key={guardian.id}
                                        className="flex items-center justify-between gap-4 px-5 py-3"
                                    >
                                        <div>
                                            <div className="text-sm font-medium text-[var(--cp-text)]">
                                                {guardian.name}
                                                <span className="ml-1 text-xs text-[var(--cp-text-muted)]">
                                                    ({guardian.relationshipLabel})
                                                </span>
                                            </div>
                                            <div className="text-xs text-[var(--cp-text-muted)]">
                                                {guardian.email ?? 'No email'} ·{' '}
                                                {guardian.phone ?? 'No phone'}
                                            </div>
                                        </div>
                                        {canUpdate && (
                                            <button
                                                type="button"
                                                className={dangerButtonClass}
                                                onClick={() => unlinkGuardian(guardian.id)}
                                            >
                                                Unlink
                                            </button>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>

                        {canUpdate && (
                            <form
                                onSubmit={submitGuardian}
                                className="grid grid-cols-1 gap-3 border-t border-[var(--cp-border)] p-5 sm:grid-cols-2"
                            >
                                <Field
                                    label="First name"
                                    htmlFor="g_first"
                                    error={guardianForm.errors.first_name}
                                >
                                    <Input
                                        id="g_first"
                                        value={guardianForm.data.first_name}
                                        onChange={(e) =>
                                            guardianForm.setData('first_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Last name"
                                    htmlFor="g_last"
                                    error={guardianForm.errors.last_name}
                                >
                                    <Input
                                        id="g_last"
                                        value={guardianForm.data.last_name}
                                        onChange={(e) =>
                                            guardianForm.setData('last_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Email"
                                    htmlFor="g_email"
                                    error={guardianForm.errors.email}
                                >
                                    <Input
                                        id="g_email"
                                        type="email"
                                        value={guardianForm.data.email}
                                        onChange={(e) =>
                                            guardianForm.setData('email', e.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Phone"
                                    htmlFor="g_phone"
                                    error={guardianForm.errors.phone}
                                >
                                    <Input
                                        id="g_phone"
                                        value={guardianForm.data.phone}
                                        onChange={(e) =>
                                            guardianForm.setData('phone', e.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Relationship"
                                    htmlFor="g_rel"
                                    error={guardianForm.errors.relationship}
                                >
                                    <select
                                        id="g_rel"
                                        className={selectClass}
                                        value={guardianForm.data.relationship}
                                        onChange={(e) =>
                                            guardianForm.setData('relationship', e.target.value)
                                        }
                                    >
                                        {relationships.map((rel) => (
                                            <option key={rel.value} value={rel.value}>
                                                {rel.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <div className="flex items-center gap-2">
                                    <input
                                        id="g_primary"
                                        type="checkbox"
                                        checked={guardianForm.data.is_primary}
                                        onChange={(e) =>
                                            guardianForm.setData('is_primary', e.target.checked)
                                        }
                                        className="h-4 w-4 rounded border-[var(--cp-border-strong)]"
                                    />
                                    <label
                                        htmlFor="g_primary"
                                        className="text-xs text-[var(--cp-text-muted)]"
                                    >
                                        Primary contact
                                    </label>
                                </div>
                                <div className="flex items-end sm:col-span-2">
                                    <Button
                                        type="submit"
                                        variant="secondary"
                                        disabled={guardianForm.processing}
                                    >
                                        Link Guardian
                                    </Button>
                                </div>
                            </form>
                        )}
                    </section>
                </div>

                <section className={cn(sectionClass, 'overflow-hidden')}>
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Class Enrollments ({enrollments.length})
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2 font-medium">Subject</th>
                                    <th className="px-4 py-2 font-medium">Term</th>
                                    <th className="px-4 py-2 font-medium">Teacher</th>
                                    <th className="px-4 py-2 font-medium">Status</th>
                                    <th className="px-4 py-2 text-right font-medium">Term Grade</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {enrollments.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-4 text-center text-[var(--cp-text-muted)]"
                                        >
                                            Not enrolled in any classes yet.
                                        </td>
                                    </tr>
                                ) : (
                                    enrollments.map((enrollment) => (
                                        <tr key={enrollment.id}>
                                            <td className="px-4 py-2 font-medium">
                                                {enrollment.subjectCode} · {enrollment.subjectName}
                                            </td>
                                            <td className="px-4 py-2 text-[var(--cp-text-muted)]">
                                                {enrollment.termName}
                                            </td>
                                            <td className="px-4 py-2 text-[var(--cp-text-muted)]">
                                                {enrollment.teacherName}
                                            </td>
                                            <td className="px-4 py-2 text-[var(--cp-text)]">
                                                {enrollment.statusLabel}
                                            </td>
                                            <td className="px-4 py-2 text-right font-semibold">
                                                {enrollment.percentage !== null
                                                    ? `${enrollment.percentage}% (${enrollment.letterGrade})`
                                                    : '—'}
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
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]"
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
