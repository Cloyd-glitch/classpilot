import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface StudentItem {
    id: number;
    studentNumber: string;
    name: string;
    sectionLabel: string;
    guardians: string;
    statusLabel: string;
}

interface PaginationInfo {
    currentPage: number;
    lastPage: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface SectionOption {
    id: number;
    label: string;
}

interface StudentsIndexProps extends PageProps {
    students: StudentItem[];
    pagination: PaginationInfo;
    sections: SectionOption[];
    search: string;
    selectedSectionId: number;
    canCreate: boolean;
}

const selectClass =
    'flex h-9 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const thClass = 'px-4 py-2.5 font-medium';
const tdClass = 'px-4 py-2.5';

function pageUrl(page: number, search: string, sectionId: number): string {
    const params = new URLSearchParams();
    params.set('page', String(page));
    if (search !== '') params.set('q', search);
    if (sectionId > 0) params.set('section_id', String(sectionId));
    return `/students?${params.toString()}`;
}

export default function StudentsIndex({
    students,
    pagination,
    sections,
    search,
    selectedSectionId,
    canCreate,
}: StudentsIndexProps) {
    const { errors, auth } = usePage<StudentsIndexProps>().props;
    const isAdmin = auth.user?.role === 'school_admin';

    const filterForm = useForm({ q: search, section_id: String(selectedSectionId || '') });
    const studentForm = useForm({
        student_number: '',
        first_name: '',
        last_name: '',
        email: '',
        section_id: '',
        guardian_first_name: '',
        guardian_last_name: '',
        guardian_email: '',
        guardian_phone: '',
    });

    function applyFilters(e: React.FormEvent) {
        e.preventDefault();
        router.get(
            '/students',
            {
                q: filterForm.data.q,
                section_id: filterForm.data.section_id,
            },
            { preserveScroll: true },
        );
    }

    function submitStudent(e: React.FormEvent) {
        e.preventDefault();
        studentForm.post('/students');
    }

    const hasFilters = search !== '' || selectedSectionId > 0;

    return (
        <AppLayout title="Students">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Students
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {isAdmin
                                ? 'Student directory, section placement, and guardian contacts.'
                                : 'Students enrolled in your assigned classes.'}
                        </p>
                    </div>
                    {canCreate && (
                        <a
                            href="/students/imports"
                            className="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]"
                        >
                            Import CSV
                        </a>
                    )}
                </div>

                <form
                    onSubmit={applyFilters}
                    className="grid grid-cols-1 items-end gap-3 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4 sm:grid-cols-12"
                >
                    <div className="sm:col-span-6">
                        <Field label="Search name or student ID" htmlFor="search_q">
                            <Input
                                id="search_q"
                                type="search"
                                value={filterForm.data.q}
                                onChange={(e) => filterForm.setData('q', e.target.value)}
                                placeholder="Search students..."
                            />
                        </Field>
                    </div>
                    <div className="sm:col-span-4">
                        <Field label="Section" htmlFor="filter_section">
                            <select
                                id="filter_section"
                                className={selectClass}
                                value={filterForm.data.section_id}
                                onChange={(e) => filterForm.setData('section_id', e.target.value)}
                            >
                                <option value="">All sections</option>
                                {sections.map((section) => (
                                    <option key={section.id} value={section.id}>
                                        {section.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>
                    <div className="flex gap-2 sm:col-span-2">
                        <Button type="submit" variant="secondary" className="flex-1">
                            Filter
                        </Button>
                        {hasFilters && (
                            <Link
                                href="/students"
                                className="px-3 py-1.5 text-sm rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]"
                            >
                                Reset
                            </Link>
                        )}
                    </div>
                </form>

                {canCreate && (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Add student
                        </h2>
                        <form
                            onSubmit={submitStudent}
                            className="mt-4 grid grid-cols-1 items-end gap-3 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-2">
                                <Field
                                    label="Student ID"
                                    htmlFor="student_number"
                                    error={studentForm.errors.student_number}
                                >
                                    <Input
                                        id="student_number"
                                        value={studentForm.data.student_number}
                                        onChange={(e) =>
                                            studentForm.setData('student_number', e.target.value)
                                        }
                                        placeholder="STU-101"
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="First name"
                                    htmlFor="first_name"
                                    error={studentForm.errors.first_name}
                                >
                                    <Input
                                        id="first_name"
                                        value={studentForm.data.first_name}
                                        onChange={(e) =>
                                            studentForm.setData('first_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Last name"
                                    htmlFor="last_name"
                                    error={studentForm.errors.last_name}
                                >
                                    <Input
                                        id="last_name"
                                        value={studentForm.data.last_name}
                                        onChange={(e) =>
                                            studentForm.setData('last_name', e.target.value)
                                        }
                                        required
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Email (optional)"
                                    htmlFor="email"
                                    error={studentForm.errors.email}
                                >
                                    <Input
                                        id="email"
                                        type="email"
                                        value={studentForm.data.email}
                                        onChange={(e) =>
                                            studentForm.setData('email', e.target.value)
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field label="Section" htmlFor="section_id">
                                    <select
                                        id="section_id"
                                        className={selectClass}
                                        value={studentForm.data.section_id}
                                        onChange={(e) =>
                                            studentForm.setData('section_id', e.target.value)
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
                            </div>

                            <div className="sm:col-span-3">
                                <Field
                                    label="Guardian first name (optional)"
                                    htmlFor="guardian_first_name"
                                    error={studentForm.errors.guardian_first_name}
                                >
                                    <Input
                                        id="guardian_first_name"
                                        value={studentForm.data.guardian_first_name}
                                        onChange={(e) =>
                                            studentForm.setData(
                                                'guardian_first_name',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Guardian last name"
                                    htmlFor="guardian_last_name"
                                    error={studentForm.errors.guardian_last_name}
                                >
                                    <Input
                                        id="guardian_last_name"
                                        value={studentForm.data.guardian_last_name}
                                        onChange={(e) =>
                                            studentForm.setData(
                                                'guardian_last_name',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Guardian email"
                                    htmlFor="guardian_email"
                                    error={studentForm.errors.guardian_email}
                                >
                                    <Input
                                        id="guardian_email"
                                        type="email"
                                        value={studentForm.data.guardian_email}
                                        onChange={(e) =>
                                            studentForm.setData('guardian_email', e.target.value)
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Phone"
                                    htmlFor="guardian_phone"
                                    error={studentForm.errors.guardian_phone}
                                >
                                    <Input
                                        id="guardian_phone"
                                        value={studentForm.data.guardian_phone}
                                        onChange={(e) =>
                                            studentForm.setData('guardian_phone', e.target.value)
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={studentForm.processing}
                                >
                                    Add Student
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
                                    <th className={thClass}>Student ID</th>
                                    <th className={thClass}>Name</th>
                                    <th className={thClass}>Section</th>
                                    <th className={thClass}>Guardians</th>
                                    <th className={thClass}>Status</th>
                                    <th className={cn(thClass, 'text-right')}>Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {students.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className={cn(
                                                tdClass,
                                                'py-6 text-center text-[var(--cp-text-muted)]',
                                            )}
                                        >
                                            No students found.
                                        </td>
                                    </tr>
                                ) : (
                                    students.map((student) => (
                                        <tr key={student.id}>
                                            <td
                                                className={cn(
                                                    tdClass,
                                                    'font-mono text-xs text-[var(--cp-text-muted)]',
                                                )}
                                            >
                                                {student.studentNumber}
                                            </td>
                                            <td className={cn(tdClass, 'font-medium')}>
                                                <Link
                                                    href={`/students/${student.id}`}
                                                    className="text-[var(--cp-primary-text)] hover:underline"
                                                >
                                                    {student.name}
                                                </Link>
                                            </td>
                                            <td
                                                className={cn(
                                                    tdClass,
                                                    'text-[var(--cp-text-muted)]',
                                                )}
                                            >
                                                {student.sectionLabel}
                                            </td>
                                            <td
                                                className={cn(
                                                    tdClass,
                                                    'text-[var(--cp-text-muted)]',
                                                )}
                                            >
                                                {student.guardians !== '' ? student.guardians : '—'}
                                            </td>
                                            <td className={tdClass}>
                                                <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)] px-2 py-0.5 text-xs font-medium text-[var(--cp-text)]">
                                                    {student.statusLabel}
                                                </span>
                                            </td>
                                            <td
                                                className={cn(
                                                    tdClass,
                                                    'whitespace-nowrap text-right',
                                                )}
                                            >
                                                <Link
                                                    href={`/students/${student.id}`}
                                                    className="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]"
                                                >
                                                    View
                                                </Link>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    {pagination.lastPage > 1 && (
                        <div className="flex items-center justify-between border-t border-[var(--cp-border)] px-4 py-3 text-sm text-[var(--cp-text-muted)]">
                            <span>
                                {pagination.from ?? 0}–{pagination.to ?? 0} of {pagination.total}
                            </span>
                            <div className="flex items-center gap-2">
                                {pagination.currentPage > 1 && (
                                    <Link
                                        href={pageUrl(
                                            pagination.currentPage - 1,
                                            search,
                                            selectedSectionId,
                                        )}
                                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1 hover:bg-[var(--cp-surface-muted)]"
                                        preserveScroll
                                    >
                                        Previous
                                    </Link>
                                )}
                                <span>
                                    Page {pagination.currentPage} of {pagination.lastPage}
                                </span>
                                {pagination.currentPage < pagination.lastPage && (
                                    <Link
                                        href={pageUrl(
                                            pagination.currentPage + 1,
                                            search,
                                            selectedSectionId,
                                        )}
                                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-3 py-1 hover:bg-[var(--cp-surface-muted)]"
                                        preserveScroll
                                    >
                                        Next
                                    </Link>
                                )}
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
