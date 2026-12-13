import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';

interface ClassItem {
    id: number;
    subjectCode: string;
    subjectName: string;
    gradeLevelName: string;
    sectionName: string;
    termName: string;
    schoolYearName: string;
    teacherName: string;
    room: string | null;
    canDelete: boolean;
}

interface OptionItem {
    id: number;
    label: string;
}

interface TeacherOption {
    id: number;
    name: string;
}

interface ClassesIndexProps extends PageProps {
    schoolClasses: ClassItem[];
    terms: OptionItem[];
    sections: OptionItem[];
    subjects: OptionItem[];
    teachers: TeacherOption[];
    canCreate: boolean;
    canViewAcademicSetup: boolean;
    isAdmin: boolean;
}

const selectClass =
    'flex h-9 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';

const linkButtonClass =
    'px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]';
const dangerButtonClass =
    'px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

export default function ClassesIndex({
    schoolClasses,
    terms,
    sections,
    subjects,
    teachers,
    canCreate,
    canViewAcademicSetup,
    isAdmin,
}: ClassesIndexProps) {
    const { errors, flash } = usePage<ClassesIndexProps>().props;

    const form = useForm({
        term_id: '',
        section_id: '',
        subject_id: '',
        teacher_id: '',
        room: '',
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post('/classes', { preserveScroll: true });
    }

    return (
        <AppLayout title={isAdmin ? 'Classes' : 'My Assigned Classes'}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            {isAdmin ? 'Classes' : 'My Assigned Classes'}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            Subjects taught to sections by assigned teachers per term.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {canViewAcademicSetup && (
                            <Link
                                href="/academics"
                                className="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]"
                            >
                                Academic Setup
                            </Link>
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

                {canCreate && (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Schedule a class
                        </h2>
                        <form
                            onSubmit={submit}
                            className="mt-4 grid grid-cols-1 items-end gap-3 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-3">
                                <Field label="Term" htmlFor="cls_term" error={form.errors.term_id}>
                                    <select
                                        id="cls_term"
                                        className={selectClass}
                                        value={form.data.term_id}
                                        onChange={(e) => form.setData('term_id', e.target.value)}
                                        required
                                    >
                                        <option value="">Select a term</option>
                                        {terms.map((term) => (
                                            <option key={term.id} value={term.id}>
                                                {term.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Section"
                                    htmlFor="cls_section"
                                    error={form.errors.section_id}
                                >
                                    <select
                                        id="cls_section"
                                        className={selectClass}
                                        value={form.data.section_id}
                                        onChange={(e) => form.setData('section_id', e.target.value)}
                                        required
                                    >
                                        <option value="">Select a section</option>
                                        {sections.map((section) => (
                                            <option key={section.id} value={section.id}>
                                                {section.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Subject"
                                    htmlFor="cls_subject"
                                    error={form.errors.subject_id}
                                >
                                    <select
                                        id="cls_subject"
                                        className={selectClass}
                                        value={form.data.subject_id}
                                        onChange={(e) => form.setData('subject_id', e.target.value)}
                                        required
                                    >
                                        <option value="">Select a subject</option>
                                        {subjects.map((subject) => (
                                            <option key={subject.id} value={subject.id}>
                                                {subject.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Teacher"
                                    htmlFor="cls_teacher"
                                    error={form.errors.teacher_id}
                                >
                                    <select
                                        id="cls_teacher"
                                        className={selectClass}
                                        value={form.data.teacher_id}
                                        onChange={(e) => form.setData('teacher_id', e.target.value)}
                                        required
                                    >
                                        <option value="">Select a teacher</option>
                                        {teachers.map((teacher) => (
                                            <option key={teacher.id} value={teacher.id}>
                                                {teacher.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-1">
                                <Field label="Room" htmlFor="cls_room" error={form.errors.room}>
                                    <Input
                                        id="cls_room"
                                        value={form.data.room}
                                        onChange={(e) => form.setData('room', e.target.value)}
                                        placeholder="201"
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-1">
                                <Button type="submit" className="w-full" disabled={form.processing}>
                                    Create
                                </Button>
                            </div>
                        </form>
                        {Object.keys(errors).length > 0 && (
                            <ul className="mt-3 list-disc space-y-1 pl-5 text-sm text-[var(--cp-danger-text)]">
                                {Object.values(errors).map((message) => (
                                    <li key={message}>{message}</li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Subject</th>
                                    <th className="px-4 py-2.5 font-medium">Grade &amp; Section</th>
                                    <th className="px-4 py-2.5 font-medium">Term</th>
                                    <th className="px-4 py-2.5 font-medium">Teacher</th>
                                    <th className="px-4 py-2.5 font-medium">Room</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {schoolClasses.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No classes found.
                                        </td>
                                    </tr>
                                ) : (
                                    schoolClasses.map((schoolClass) => (
                                        <tr key={schoolClass.id}>
                                            <td className="px-4 py-2.5 font-medium">
                                                <Link
                                                    href={`/classes/${schoolClass.id}`}
                                                    className="text-[var(--cp-primary-text)] hover:underline"
                                                >
                                                    {schoolClass.subjectCode} ·{' '}
                                                    {schoolClass.subjectName}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {schoolClass.gradeLevelName} —{' '}
                                                {schoolClass.sectionName}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {schoolClass.schoolYearName} ·{' '}
                                                {schoolClass.termName}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text)]">
                                                {schoolClass.teacherName}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {schoolClass.room ?? '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <span className="space-x-2">
                                                    <a
                                                        href={`/classes/${schoolClass.id}/attendance`}
                                                        className={linkButtonClass}
                                                    >
                                                        Attendance
                                                    </a>
                                                    <a
                                                        href={`/classes/${schoolClass.id}/gradebook`}
                                                        className={linkButtonClass}
                                                    >
                                                        Gradebook
                                                    </a>
                                                    <Link
                                                        href={`/classes/${schoolClass.id}`}
                                                        className={linkButtonClass}
                                                    >
                                                        Open
                                                    </Link>
                                                    {schoolClass.canDelete && (
                                                        <button
                                                            type="button"
                                                            className={dangerButtonClass}
                                                            onClick={() =>
                                                                router.delete(
                                                                    `/classes/${schoolClass.id}`,
                                                                    { preserveScroll: true },
                                                                )
                                                            }
                                                        >
                                                            Archive
                                                        </button>
                                                    )}
                                                </span>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
