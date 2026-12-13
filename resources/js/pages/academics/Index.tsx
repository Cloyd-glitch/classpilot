import { router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface SchoolYearItem {
    id: number;
    name: string;
    startsOn: string;
    endsOn: string;
    isCurrent: boolean;
}

interface TermItem {
    id: number;
    schoolYearId: number;
    schoolYearName: string | null;
    name: string;
    sequence: number;
    startsOn: string;
    endsOn: string;
    isCurrent: boolean;
}

interface GradeLevelItem {
    id: number;
    name: string;
    code: string;
    sortOrder: number;
}

interface SectionItem {
    id: number;
    name: string;
    schoolYearId: number;
    schoolYearName: string | null;
    gradeLevelId: number;
    gradeLevelName: string | null;
    adviserId: number | null;
    adviserName: string | null;
    capacity: number | null;
}

interface SubjectItem {
    id: number;
    code: string;
    name: string;
}

interface TeacherOption {
    id: number;
    name: string;
}

interface AcademicsProps extends PageProps {
    schoolYears: SchoolYearItem[];
    terms: TermItem[];
    gradeLevels: GradeLevelItem[];
    sections: SectionItem[];
    subjects: SubjectItem[];
    staffTeachers: TeacherOption[];
}

const selectClass =
    'flex h-9 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';

const thClass = 'px-4 py-2 font-medium';
const tdClass = 'px-4 py-2';
const actionButtonClass =
    'px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';
const dangerButtonClass =
    'px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

function Card({
    title,
    children,
    className,
}: {
    title: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]',
                className,
            )}
        >
            <div className="border-b border-[var(--cp-border)] px-5 py-4">
                <h2 className="text-base font-semibold text-[var(--cp-text)]">{title}</h2>
            </div>
            {children}
        </section>
    );
}

function Table({ head, children }: { head: string[]; children: ReactNode }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                    <tr>
                        {head.map((label, i) => (
                            <th
                                key={label}
                                className={cn(thClass, i === head.length - 1 && 'text-right')}
                            >
                                {label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-[var(--cp-border)]">{children}</tbody>
            </table>
        </div>
    );
}

function EmptyRow({ colSpan, label }: { colSpan: number; label: string }) {
    return (
        <tr>
            <td
                colSpan={colSpan}
                className={cn(tdClass, 'text-center text-[var(--cp-text-muted)]')}
            >
                {label}
            </td>
        </tr>
    );
}

function CurrentBadge() {
    return (
        <span className="ml-1 inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] px-2 py-0.5 text-xs text-[var(--cp-success-text)]">
            Current
        </span>
    );
}

function rowAction(url: string, method: 'patch' | 'delete') {
    router.visit(url, { method, preserveScroll: true });
}

export default function AcademicsIndex({
    schoolYears,
    terms,
    gradeLevels,
    sections,
    subjects,
    staffTeachers,
}: AcademicsProps) {
    const { errors } = usePage<AcademicsProps>().props;

    const yearForm = useForm({
        name: '',
        starts_on: '',
        ends_on: '',
        is_current: false,
    });

    const termForm = useForm({
        school_year_id: '',
        name: '',
        sequence: '1',
        starts_on: '',
        ends_on: '',
        is_current: false,
    });

    const gradeForm = useForm({ name: '', code: '', sort_order: '0' });
    const subjectForm = useForm({ code: '', name: '' });

    const sectionForm = useForm({
        school_year_id: '',
        grade_level_id: '',
        name: '',
        adviser_user_id: '',
        capacity: '',
    });

    function submitYear(e: React.FormEvent) {
        e.preventDefault();
        yearForm.post('/academics/school-years', { preserveScroll: true });
    }

    function submitTerm(e: React.FormEvent) {
        e.preventDefault();
        termForm.post('/academics/terms', { preserveScroll: true });
    }

    function submitGrade(e: React.FormEvent) {
        e.preventDefault();
        gradeForm.post('/academics/grade-levels', { preserveScroll: true });
    }

    function submitSubject(e: React.FormEvent) {
        e.preventDefault();
        subjectForm.post('/academics/subjects', { preserveScroll: true });
    }

    function submitSection(e: React.FormEvent) {
        e.preventDefault();
        sectionForm.post('/academics/sections', { preserveScroll: true });
    }

    return (
        <AppLayout title="Academic Structure">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Academic Structure
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            Configure school years, terms, grade levels, sections, and subjects
                            before scheduling classes.
                        </p>
                    </div>
                    <Button asChild>
                        <a href="/classes">Manage Classes</a>
                    </Button>
                </div>

                {errors && Object.keys(errors).length > 0 && (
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

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <Card title="School Years">
                        <form
                            onSubmit={submitYear}
                            className="grid grid-cols-1 items-end gap-3 border-b border-[var(--cp-border)] p-5 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-4">
                                <Field label="Name" htmlFor="sy_name" error={yearForm.errors.name}>
                                    <Input
                                        id="sy_name"
                                        value={yearForm.data.name}
                                        onChange={(e) => yearForm.setData('name', e.target.value)}
                                        placeholder="2026-2027"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Starts"
                                    htmlFor="sy_start"
                                    error={yearForm.errors.starts_on}
                                >
                                    <Input
                                        id="sy_start"
                                        type="date"
                                        value={yearForm.data.starts_on}
                                        onChange={(e) =>
                                            yearForm.setData('starts_on', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Ends"
                                    htmlFor="sy_end"
                                    error={yearForm.errors.ends_on}
                                >
                                    <Input
                                        id="sy_end"
                                        type="date"
                                        value={yearForm.data.ends_on}
                                        onChange={(e) =>
                                            yearForm.setData('ends_on', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={yearForm.processing}
                                >
                                    Add
                                </Button>
                            </div>
                            <div className="flex items-center gap-2 sm:col-span-12">
                                <input
                                    id="sy_current"
                                    type="checkbox"
                                    checked={yearForm.data.is_current}
                                    onChange={(e) =>
                                        yearForm.setData('is_current', e.target.checked)
                                    }
                                    className="h-4 w-4 rounded border-[var(--cp-border-strong)]"
                                />
                                <label
                                    htmlFor="sy_current"
                                    className="text-xs text-[var(--cp-text-muted)]"
                                >
                                    Set as current school year
                                </label>
                            </div>
                        </form>
                        <Table head={['Year', 'Dates', 'Actions']}>
                            {schoolYears.length === 0 ? (
                                <EmptyRow colSpan={3} label="No school years yet." />
                            ) : (
                                schoolYears.map((year) => (
                                    <tr key={year.id}>
                                        <td className={cn(tdClass, 'font-medium')}>
                                            {year.name}
                                            {year.isCurrent ? <CurrentBadge /> : null}
                                        </td>
                                        <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                            {year.startsOn} → {year.endsOn}
                                        </td>
                                        <td className={cn(tdClass, 'whitespace-nowrap text-right')}>
                                            {!year.isCurrent && (
                                                <button
                                                    type="button"
                                                    className={cn(actionButtonClass, 'mr-1')}
                                                    onClick={() =>
                                                        rowAction(
                                                            `/academics/school-years/${year.id}/current`,
                                                            'patch',
                                                        )
                                                    }
                                                >
                                                    Set current
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                className={dangerButtonClass}
                                                onClick={() =>
                                                    rowAction(
                                                        `/academics/school-years/${year.id}`,
                                                        'delete',
                                                    )
                                                }
                                            >
                                                Archive
                                            </button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </Table>
                    </Card>

                    <Card title="Terms / Grading Periods">
                        <form
                            onSubmit={submitTerm}
                            className="grid grid-cols-1 items-end gap-3 border-b border-[var(--cp-border)] p-5 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-5">
                                <Field
                                    label="School Year"
                                    htmlFor="term_year"
                                    error={termForm.errors.school_year_id}
                                >
                                    <select
                                        id="term_year"
                                        className={selectClass}
                                        value={termForm.data.school_year_id}
                                        onChange={(e) =>
                                            termForm.setData('school_year_id', e.target.value)
                                        }
                                        required
                                    >
                                        <option value="">Select a year</option>
                                        {schoolYears.map((year) => (
                                            <option key={year.id} value={year.id}>
                                                {year.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-5">
                                <Field
                                    label="Term Name"
                                    htmlFor="term_name"
                                    error={termForm.errors.name}
                                >
                                    <Input
                                        id="term_name"
                                        value={termForm.data.name}
                                        onChange={(e) => termForm.setData('name', e.target.value)}
                                        placeholder="Quarter 1"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Order"
                                    htmlFor="term_seq"
                                    error={termForm.errors.sequence}
                                >
                                    <Input
                                        id="term_seq"
                                        type="number"
                                        min={1}
                                        max={20}
                                        value={termForm.data.sequence}
                                        onChange={(e) =>
                                            termForm.setData('sequence', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-5">
                                <Field
                                    label="Starts"
                                    htmlFor="term_start"
                                    error={termForm.errors.starts_on}
                                >
                                    <Input
                                        id="term_start"
                                        type="date"
                                        value={termForm.data.starts_on}
                                        onChange={(e) =>
                                            termForm.setData('starts_on', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-5">
                                <Field
                                    label="Ends"
                                    htmlFor="term_end"
                                    error={termForm.errors.ends_on}
                                >
                                    <Input
                                        id="term_end"
                                        type="date"
                                        value={termForm.data.ends_on}
                                        onChange={(e) =>
                                            termForm.setData('ends_on', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={termForm.processing}
                                >
                                    Add
                                </Button>
                            </div>
                            <div className="flex items-center gap-2 sm:col-span-12">
                                <input
                                    id="term_current"
                                    type="checkbox"
                                    checked={termForm.data.is_current}
                                    onChange={(e) =>
                                        termForm.setData('is_current', e.target.checked)
                                    }
                                    className="h-4 w-4 rounded border-[var(--cp-border-strong)]"
                                />
                                <label
                                    htmlFor="term_current"
                                    className="text-xs text-[var(--cp-text-muted)]"
                                >
                                    Set as current term
                                </label>
                            </div>
                        </form>
                        <Table head={['Term', 'Year', 'Actions']}>
                            {terms.length === 0 ? (
                                <EmptyRow colSpan={3} label="No terms yet." />
                            ) : (
                                terms.map((term) => (
                                    <tr key={term.id}>
                                        <td className={cn(tdClass, 'font-medium')}>
                                            {term.name}
                                            {term.isCurrent ? <CurrentBadge /> : null}
                                        </td>
                                        <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                            {term.schoolYearName}
                                        </td>
                                        <td className={cn(tdClass, 'whitespace-nowrap text-right')}>
                                            {!term.isCurrent && (
                                                <button
                                                    type="button"
                                                    className={cn(actionButtonClass, 'mr-1')}
                                                    onClick={() =>
                                                        rowAction(
                                                            `/academics/terms/${term.id}/current`,
                                                            'patch',
                                                        )
                                                    }
                                                >
                                                    Set current
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                className={dangerButtonClass}
                                                onClick={() =>
                                                    rowAction(
                                                        `/academics/terms/${term.id}`,
                                                        'delete',
                                                    )
                                                }
                                            >
                                                Archive
                                            </button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </Table>
                    </Card>

                    <Card title="Grade Levels">
                        <form
                            onSubmit={submitGrade}
                            className="grid grid-cols-1 items-end gap-3 border-b border-[var(--cp-border)] p-5 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-5">
                                <Field label="Name" htmlFor="gl_name" error={gradeForm.errors.name}>
                                    <Input
                                        id="gl_name"
                                        value={gradeForm.data.name}
                                        onChange={(e) => gradeForm.setData('name', e.target.value)}
                                        placeholder="Grade 7"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field label="Code" htmlFor="gl_code" error={gradeForm.errors.code}>
                                    <Input
                                        id="gl_code"
                                        value={gradeForm.data.code}
                                        onChange={(e) => gradeForm.setData('code', e.target.value)}
                                        placeholder="G7"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Order"
                                    htmlFor="gl_order"
                                    error={gradeForm.errors.sort_order}
                                >
                                    <Input
                                        id="gl_order"
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={gradeForm.data.sort_order}
                                        onChange={(e) =>
                                            gradeForm.setData('sort_order', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={gradeForm.processing}
                                >
                                    Add
                                </Button>
                            </div>
                        </form>
                        <Table head={['Code', 'Name', 'Actions']}>
                            {gradeLevels.length === 0 ? (
                                <EmptyRow colSpan={3} label="No grade levels yet." />
                            ) : (
                                gradeLevels.map((level) => (
                                    <tr key={level.id}>
                                        <td className={cn(tdClass, 'font-medium')}>{level.code}</td>
                                        <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                            {level.name}
                                        </td>
                                        <td className={cn(tdClass, 'text-right')}>
                                            <button
                                                type="button"
                                                className={dangerButtonClass}
                                                onClick={() =>
                                                    rowAction(
                                                        `/academics/grade-levels/${level.id}`,
                                                        'delete',
                                                    )
                                                }
                                            >
                                                Archive
                                            </button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </Table>
                    </Card>

                    <Card title="Subjects">
                        <form
                            onSubmit={submitSubject}
                            className="grid grid-cols-1 items-end gap-3 border-b border-[var(--cp-border)] p-5 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-4">
                                <Field
                                    label="Code"
                                    htmlFor="subj_code"
                                    error={subjectForm.errors.code}
                                >
                                    <Input
                                        id="subj_code"
                                        value={subjectForm.data.code}
                                        onChange={(e) =>
                                            subjectForm.setData('code', e.target.value)
                                        }
                                        placeholder="MATH-7"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-6">
                                <Field
                                    label="Subject Name"
                                    htmlFor="subj_name"
                                    error={subjectForm.errors.name}
                                >
                                    <Input
                                        id="subj_name"
                                        value={subjectForm.data.name}
                                        onChange={(e) =>
                                            subjectForm.setData('name', e.target.value)
                                        }
                                        placeholder="Mathematics 7"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={subjectForm.processing}
                                >
                                    Add
                                </Button>
                            </div>
                        </form>
                        <Table head={['Code', 'Name', 'Actions']}>
                            {subjects.length === 0 ? (
                                <EmptyRow colSpan={3} label="No subjects yet." />
                            ) : (
                                subjects.map((subject) => (
                                    <tr key={subject.id}>
                                        <td className={cn(tdClass, 'font-medium')}>
                                            {subject.code}
                                        </td>
                                        <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                            {subject.name}
                                        </td>
                                        <td className={cn(tdClass, 'text-right')}>
                                            <button
                                                type="button"
                                                className={dangerButtonClass}
                                                onClick={() =>
                                                    rowAction(
                                                        `/academics/subjects/${subject.id}`,
                                                        'delete',
                                                    )
                                                }
                                            >
                                                Archive
                                            </button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </Table>
                    </Card>
                </div>

                <Card title="Sections">
                    <form
                        onSubmit={submitSection}
                        className="grid grid-cols-1 items-end gap-3 border-b border-[var(--cp-border)] p-5 sm:grid-cols-12"
                    >
                        <div className="sm:col-span-3">
                            <Field
                                label="School Year"
                                htmlFor="sec_year"
                                error={sectionForm.errors.school_year_id}
                            >
                                <select
                                    id="sec_year"
                                    className={selectClass}
                                    value={sectionForm.data.school_year_id}
                                    onChange={(e) =>
                                        sectionForm.setData('school_year_id', e.target.value)
                                    }
                                    required
                                >
                                    <option value="">Select a year</option>
                                    {schoolYears.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                        <div className="sm:col-span-2">
                            <Field
                                label="Grade Level"
                                htmlFor="sec_grade"
                                error={sectionForm.errors.grade_level_id}
                            >
                                <select
                                    id="sec_grade"
                                    className={selectClass}
                                    value={sectionForm.data.grade_level_id}
                                    onChange={(e) =>
                                        sectionForm.setData('grade_level_id', e.target.value)
                                    }
                                    required
                                >
                                    <option value="">Select grade</option>
                                    {gradeLevels.map((level) => (
                                        <option key={level.id} value={level.id}>
                                            {level.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                        <div className="sm:col-span-2">
                            <Field
                                label="Section Name"
                                htmlFor="sec_name"
                                error={sectionForm.errors.name}
                            >
                                <Input
                                    id="sec_name"
                                    value={sectionForm.data.name}
                                    onChange={(e) => sectionForm.setData('name', e.target.value)}
                                    placeholder="Section A"
                                    required
                                />
                            </Field>
                        </div>
                        <div className="sm:col-span-2">
                            <Field
                                label="Adviser"
                                htmlFor="sec_adviser"
                                error={sectionForm.errors.adviser_user_id}
                            >
                                <select
                                    id="sec_adviser"
                                    className={selectClass}
                                    value={sectionForm.data.adviser_user_id}
                                    onChange={(e) =>
                                        sectionForm.setData('adviser_user_id', e.target.value)
                                    }
                                >
                                    <option value="">Unassigned</option>
                                    {staffTeachers.map((teacher) => (
                                        <option key={teacher.id} value={teacher.id}>
                                            {teacher.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                        <div className="sm:col-span-1">
                            <Field
                                label="Cap"
                                htmlFor="sec_cap"
                                error={sectionForm.errors.capacity}
                            >
                                <Input
                                    id="sec_cap"
                                    type="number"
                                    min={1}
                                    max={500}
                                    placeholder="35"
                                    value={sectionForm.data.capacity}
                                    onChange={(e) =>
                                        sectionForm.setData('capacity', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                        <div className="sm:col-span-2">
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={sectionForm.processing}
                            >
                                Add Section
                            </Button>
                        </div>
                    </form>
                    <Table
                        head={[
                            'Section',
                            'Grade Level',
                            'School Year',
                            'Adviser',
                            'Capacity',
                            'Actions',
                        ]}
                    >
                        {sections.length === 0 ? (
                            <EmptyRow colSpan={6} label="No sections yet." />
                        ) : (
                            sections.map((section) => (
                                <tr key={section.id}>
                                    <td className={cn(tdClass, 'font-medium')}>{section.name}</td>
                                    <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                        {section.gradeLevelName}
                                    </td>
                                    <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                        {section.schoolYearName}
                                    </td>
                                    <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                        {section.adviserName ?? 'Unassigned'}
                                    </td>
                                    <td className={cn(tdClass, 'text-[var(--cp-text-muted)]')}>
                                        {section.capacity ?? '—'}
                                    </td>
                                    <td className={cn(tdClass, 'text-right')}>
                                        <button
                                            type="button"
                                            className={dangerButtonClass}
                                            onClick={() =>
                                                rowAction(
                                                    `/academics/sections/${section.id}`,
                                                    'delete',
                                                )
                                            }
                                        >
                                            Archive
                                        </button>
                                    </td>
                                </tr>
                            ))
                        )}
                    </Table>
                </Card>
            </div>
        </AppLayout>
    );
}
