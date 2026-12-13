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

interface Category {
    id: number;
    name: string;
    weight: number;
    dropLowest: number;
}

interface Assessment {
    id: number;
    title: string;
    maxPoints: number;
    dueDate: string | null;
    categoryId: number;
    categoryName: string;
}

interface StudentRow {
    id: number;
    studentNumber: string;
    studentName: string;
    fullName: string;
}

interface CellState {
    points_earned: string;
    is_excused: boolean;
}

type ScoreMatrix = Record<string, Record<string, CellState>>;

interface ComputedGrade {
    percentage: number | null;
    letterGrade: string | null;
}

interface OptionItem {
    value: string;
    label: string;
}

interface GradebookProps extends PageProps {
    schoolClass: ClassDetail;
    categories: Category[];
    weightTotal: number;
    assessments: Assessment[];
    students: StudentRow[];
    scoreMatrix: ScoreMatrix;
    computedGrades: Record<number, ComputedGrade>;
    formula: {
        computationMode: string;
        missingScorePolicy: string;
        roundPrecision: number;
    };
    hasClassOverride: boolean;
    computationModes: OptionItem[];
    missingScorePolicies: OptionItem[];
}

const inputClass =
    'rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const selectClass = cn(inputClass, 'w-full');
const headerLinkClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden';
const tableHeadClass =
    'bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]';
const dangerButtonClass =
    'px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

export default function GradebookIndex({
    schoolClass,
    categories,
    weightTotal,
    assessments,
    students,
    scoreMatrix: initialMatrix,
    computedGrades,
    formula,
    hasClassOverride,
    computationModes,
    missingScorePolicies,
}: GradebookProps) {
    const { errors, flash } = usePage<GradebookProps>().props;
    const classId = schoolClass.id;
    const base = `/classes/${classId}/gradebook`;

    const [matrix, setMatrix] = useState<ScoreMatrix>(initialMatrix);

    const categoryForm = useForm({ name: '', weight: '25', drop_lowest: '0' });
    const assessmentForm = useForm({
        title: '',
        assessment_category_id: categories[0] ? String(categories[0].id) : '',
        max_points: '100',
        due_date: '',
    });
    const formulaForm = useForm({
        computation_mode: formula.computationMode,
        missing_score_policy: formula.missingScorePolicy,
        round_precision: String(formula.roundPrecision),
    });

    const errorList = Object.values(errors);

    const addCategory = () => {
        categoryForm.post(`${base}/categories`, {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => categoryForm.reset(),
        });
    };

    const addAssessment = () => {
        assessmentForm.transform((data) => ({
            ...data,
            due_date: data.due_date === '' ? null : data.due_date,
        }));
        assessmentForm.post(`${base}/assessments`, {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => assessmentForm.reset('title', 'due_date'),
        });
    };

    const saveFormula = () => {
        formulaForm.post(`${base}/formula`, { preserveScroll: true, preserveState: false });
    };

    const updateCell = (assessmentId: number, studentId: number, patch: Partial<CellState>) => {
        setMatrix((prev) => ({
            ...prev,
            [assessmentId]: {
                ...prev[assessmentId],
                [studentId]: {
                    ...(prev[assessmentId]?.[studentId] ?? {
                        points_earned: '',
                        is_excused: false,
                    }),
                    ...patch,
                },
            },
        }));
    };

    const saveScores = () => {
        router.post(
            `${base}/scores`,
            { score_matrix: JSON.parse(JSON.stringify(matrix)) },
            { preserveScroll: true, preserveState: false },
        );
    };

    return (
        <AppLayout title={`Gradebook — ${schoolClass.subjectName}`}>
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {schoolClass.schoolYearName} · {schoolClass.termName} ·{' '}
                            {schoolClass.gradeLevelName} — {schoolClass.sectionName}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Gradebook: {schoolClass.subjectCode} · {schoolClass.subjectName}
                        </h1>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link href={`/classes/${classId}/attendance`} className={headerLinkClass}>
                            Attendance
                        </Link>
                        <Link href={`/classes/${classId}`} className={headerLinkClass}>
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
                    <section className={cardClass}>
                        <div className="flex items-center justify-between border-b border-[var(--cp-border)] px-5 py-3.5">
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Assessment Categories
                            </h2>
                            <span
                                className={cn(
                                    'rounded-[var(--cp-radius-sm)] px-2 py-0.5 text-xs font-medium',
                                    weightTotal === 100
                                        ? 'bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]'
                                        : 'bg-[var(--cp-warning-soft)] text-[var(--cp-warning-text)]',
                                )}
                            >
                                Total Weight: {weightTotal}% / 100%
                            </span>
                        </div>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                addCategory();
                            }}
                            className="grid grid-cols-1 items-end gap-2 border-b border-[var(--cp-border)] p-4 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-5">
                                <Field label="Name" htmlFor="cat_name" error={errors.name}>
                                    <input
                                        id="cat_name"
                                        type="text"
                                        value={categoryForm.data.name}
                                        onChange={(e) =>
                                            categoryForm.setData('name', e.target.value)
                                        }
                                        required
                                        placeholder="Quizzes"
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Weight (%)"
                                    htmlFor="cat_weight"
                                    error={errors.weight}
                                >
                                    <input
                                        id="cat_weight"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        value={categoryForm.data.weight}
                                        onChange={(e) =>
                                            categoryForm.setData('weight', e.target.value)
                                        }
                                        required
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Drop Low"
                                    htmlFor="cat_drop"
                                    error={errors.drop_lowest}
                                >
                                    <input
                                        id="cat_drop"
                                        type="number"
                                        min="0"
                                        max="5"
                                        value={categoryForm.data.drop_lowest}
                                        onChange={(e) =>
                                            categoryForm.setData('drop_lowest', e.target.value)
                                        }
                                        required
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Button
                                    type="submit"
                                    disabled={categoryForm.processing}
                                    className="w-full"
                                >
                                    Add
                                </Button>
                            </div>
                        </form>

                        <div className="divide-y divide-[var(--cp-border)] text-sm">
                            {categories.length === 0 ? (
                                <div className="px-4 py-4 text-center text-xs text-[var(--cp-text-muted)]">
                                    Add at least one category before creating assessments.
                                </div>
                            ) : (
                                categories.map((category) => (
                                    <div
                                        key={category.id}
                                        className="flex items-center justify-between gap-2 px-4 py-2"
                                    >
                                        <div>
                                            <span className="font-medium text-[var(--cp-text)]">
                                                {category.name}
                                            </span>
                                            <span className="ml-2 text-xs text-[var(--cp-text-muted)]">
                                                {category.weight}%
                                            </span>
                                            {category.dropLowest > 0 && (
                                                <span className="ml-1 text-xs text-[var(--cp-text-muted)]">
                                                    (drop lowest {category.dropLowest})
                                                </span>
                                            )}
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.delete(`${base}/categories/${category.id}`, {
                                                    preserveScroll: true,
                                                    preserveState: false,
                                                })
                                            }
                                            className={dangerButtonClass}
                                        >
                                            Archive
                                        </button>
                                    </div>
                                ))
                            )}
                        </div>
                    </section>

                    <section className={cardClass}>
                        <div className="flex items-center justify-between border-b border-[var(--cp-border)] px-5 py-3.5">
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Term-Grade Formula
                            </h2>
                            <span className="text-xs text-[var(--cp-text-muted)]">
                                {hasClassOverride
                                    ? 'Class Override Active'
                                    : 'Using School Default'}
                            </span>
                        </div>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                saveFormula();
                            }}
                            className="grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-5">
                                <Field
                                    label="Computation Mode"
                                    htmlFor="f_mode"
                                    error={errors.computation_mode}
                                >
                                    <select
                                        id="f_mode"
                                        value={formulaForm.data.computation_mode}
                                        onChange={(e) =>
                                            formulaForm.setData('computation_mode', e.target.value)
                                        }
                                        className={cn(selectClass, 'mt-1')}
                                    >
                                        {computationModes.map((mode) => (
                                            <option key={mode.value} value={mode.value}>
                                                {mode.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-5">
                                <Field
                                    label="Missing Scores"
                                    htmlFor="f_missing"
                                    error={errors.missing_score_policy}
                                >
                                    <select
                                        id="f_missing"
                                        value={formulaForm.data.missing_score_policy}
                                        onChange={(e) =>
                                            formulaForm.setData(
                                                'missing_score_policy',
                                                e.target.value,
                                            )
                                        }
                                        className={cn(selectClass, 'mt-1')}
                                    >
                                        {missingScorePolicies.map((policy) => (
                                            <option key={policy.value} value={policy.value}>
                                                {policy.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Decimals"
                                    htmlFor="f_round"
                                    error={errors.round_precision}
                                >
                                    <input
                                        id="f_round"
                                        type="number"
                                        min="0"
                                        max="4"
                                        value={formulaForm.data.round_precision}
                                        onChange={(e) =>
                                            formulaForm.setData('round_precision', e.target.value)
                                        }
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="flex flex-wrap items-center gap-2 pt-1 sm:col-span-12">
                                <Button type="submit" disabled={formulaForm.processing}>
                                    Save Class Formula
                                </Button>
                                {hasClassOverride && (
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() =>
                                            router.delete(`${base}/formula`, {
                                                preserveScroll: true,
                                                preserveState: false,
                                            })
                                        }
                                    >
                                        Use School Default
                                    </Button>
                                )}
                            </div>
                        </form>
                    </section>
                </div>

                {categories.length > 0 && (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                        <h2 className="text-sm font-semibold text-[var(--cp-text)]">
                            Add Assessment
                        </h2>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                addAssessment();
                            }}
                            className="mt-3 grid grid-cols-1 items-end gap-3 sm:grid-cols-12"
                        >
                            <div className="sm:col-span-4">
                                <Field label="Title" htmlFor="assess_title" error={errors.title}>
                                    <input
                                        id="assess_title"
                                        type="text"
                                        value={assessmentForm.data.title}
                                        onChange={(e) =>
                                            assessmentForm.setData('title', e.target.value)
                                        }
                                        required
                                        placeholder="Quiz 1: Fractions"
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-3">
                                <Field
                                    label="Category"
                                    htmlFor="assess_cat"
                                    error={errors.assessment_category_id}
                                >
                                    <select
                                        id="assess_cat"
                                        value={assessmentForm.data.assessment_category_id}
                                        onChange={(e) =>
                                            assessmentForm.setData(
                                                'assessment_category_id',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        className={cn(selectClass, 'mt-1')}
                                    >
                                        {categories.map((category) => (
                                            <option key={category.id} value={category.id}>
                                                {category.name} ({category.weight}%)
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Max Points"
                                    htmlFor="assess_max"
                                    error={errors.max_points}
                                >
                                    <input
                                        id="assess_max"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={assessmentForm.data.max_points}
                                        onChange={(e) =>
                                            assessmentForm.setData('max_points', e.target.value)
                                        }
                                        required
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-2">
                                <Field
                                    label="Due Date"
                                    htmlFor="assess_due"
                                    error={errors.due_date}
                                >
                                    <input
                                        id="assess_due"
                                        type="date"
                                        value={assessmentForm.data.due_date}
                                        onChange={(e) =>
                                            assessmentForm.setData('due_date', e.target.value)
                                        }
                                        className={cn(inputClass, 'mt-1 w-full')}
                                    />
                                </Field>
                            </div>
                            <div className="sm:col-span-1">
                                <Button
                                    type="submit"
                                    disabled={assessmentForm.processing}
                                    className="w-full"
                                >
                                    Add
                                </Button>
                            </div>
                        </form>
                    </section>
                )}

                <section className={cardClass}>
                    <div className="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--cp-border)] px-5 py-4">
                        <div>
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Score Entry &amp; Term Grades
                            </h2>
                            <p className="text-xs text-[var(--cp-text-muted)]">
                                Enter points earned or toggle Excused (Ex). Leave blank for
                                ungraded.
                            </p>
                        </div>
                        {assessments.length > 0 && students.length > 0 && (
                            <Button type="button" onClick={saveScores}>
                                Save Scores
                            </Button>
                        )}
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className={tableHeadClass}>
                                <tr>
                                    <th className="sticky left-0 bg-[var(--cp-surface-muted)] px-4 py-2.5 font-medium">
                                        Student
                                    </th>
                                    {assessments.map((assessment) => (
                                        <th
                                            key={assessment.id}
                                            className="min-w-36 px-3 py-2.5 font-medium"
                                        >
                                            <div className="flex items-start justify-between gap-1">
                                                <div>
                                                    <div className="normal-case font-semibold text-[var(--cp-text)]">
                                                        {assessment.title}
                                                    </div>
                                                    <div className="text-[11px] normal-case text-[var(--cp-text-muted)]">
                                                        {assessment.categoryName} · /
                                                        {assessment.maxPoints}
                                                    </div>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        router.delete(
                                                            `${base}/assessments/${assessment.id}`,
                                                            {
                                                                preserveScroll: true,
                                                                preserveState: false,
                                                            },
                                                        )
                                                    }
                                                    title="Archive assessment"
                                                    className="cursor-pointer text-[11px] text-[var(--cp-danger-text)] hover:underline"
                                                >
                                                    ×
                                                </button>
                                            </div>
                                        </th>
                                    ))}
                                    <th className="px-4 py-2.5 text-right font-medium">
                                        Term Grade
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {students.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={assessments.length + 2}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            Enroll active students in this class to enter scores.
                                        </td>
                                    </tr>
                                ) : (
                                    students.map((student) => {
                                        const grade = computedGrades[student.id];
                                        return (
                                            <tr key={student.id}>
                                                <td className="sticky left-0 bg-[var(--cp-surface)] px-4 py-2">
                                                    <div className="font-medium text-[var(--cp-text)]">
                                                        {student.studentName}
                                                    </div>
                                                    <div className="font-mono text-xs text-[var(--cp-text-muted)]">
                                                        {student.studentNumber}
                                                    </div>
                                                </td>
                                                {assessments.map((assessment) => {
                                                    const cell = matrix[assessment.id]?.[
                                                        student.id
                                                    ] ?? {
                                                        points_earned: '',
                                                        is_excused: false,
                                                    };
                                                    return (
                                                        <td
                                                            key={assessment.id}
                                                            className="px-3 py-2"
                                                        >
                                                            <div className="flex items-center gap-1.5">
                                                                <input
                                                                    type="number"
                                                                    step="0.01"
                                                                    min="0"
                                                                    max={assessment.maxPoints}
                                                                    value={cell.points_earned}
                                                                    onChange={(e) =>
                                                                        updateCell(
                                                                            assessment.id,
                                                                            student.id,
                                                                            {
                                                                                points_earned:
                                                                                    e.target.value,
                                                                            },
                                                                        )
                                                                    }
                                                                    aria-label={`${assessment.title} score for ${student.fullName}`}
                                                                    disabled={cell.is_excused}
                                                                    placeholder="—"
                                                                    className="w-20 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-sm disabled:opacity-50"
                                                                />
                                                                <label
                                                                    className="inline-flex cursor-pointer items-center gap-1 text-xs text-[var(--cp-text-muted)]"
                                                                    title="Excuse from assessment"
                                                                >
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={cell.is_excused}
                                                                        onChange={(e) =>
                                                                            updateCell(
                                                                                assessment.id,
                                                                                student.id,
                                                                                {
                                                                                    is_excused:
                                                                                        e.target
                                                                                            .checked,
                                                                                },
                                                                            )
                                                                        }
                                                                        className="h-3.5 w-3.5 rounded border-[var(--cp-border)]"
                                                                    />
                                                                    <span>Ex</span>
                                                                </label>
                                                            </div>
                                                        </td>
                                                    );
                                                })}
                                                <td className="whitespace-nowrap px-4 py-2 text-right font-semibold">
                                                    {grade?.percentage != null ? (
                                                        <>
                                                            <span>
                                                                {grade.percentage.toFixed(
                                                                    formula.roundPrecision,
                                                                )}
                                                                %
                                                            </span>
                                                            <span className="ml-1 inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2 py-0.5 text-xs text-[var(--cp-primary-text)]">
                                                                {grade.letterGrade}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        <span className="text-[var(--cp-text-muted)]">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
