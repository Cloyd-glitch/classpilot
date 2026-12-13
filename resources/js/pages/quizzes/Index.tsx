import { Link, router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useEffect } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface QuizItem {
    id: number;
    title: string;
    createdByName: string | null;
    status: string;
    statusLabel: string;
    isReady: boolean;
    questionCount: number;
}

interface QuizzesIndexProps extends PageProps {
    schoolClass: {
        id: number;
        subjectCode: string;
        subjectName: string;
        termLabel: string;
        sectionLabel: string;
        teacherName: string;
    };
    quizzes: QuizItem[];
    questionTypes: { value: string; label: string }[];
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const smallButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]';
const dangerSmallButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

const statusBadgeClasses: Record<string, string> = {
    completed: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)]',
    failed: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)]',
};

export default function QuizzesIndex({ schoolClass, quizzes, questionTypes }: QuizzesIndexProps) {
    const { errors, flash } = usePage<QuizzesIndexProps>().props;
    const base = `/classes/${schoolClass.id}/quizzes`;

    const hasGenerating = quizzes.some(
        (quiz) => quiz.status !== 'completed' && quiz.status !== 'failed',
    );

    useEffect(() => {
        if (!hasGenerating) {
            return;
        }
        const interval = setInterval(() => {
            router.reload({ only: ['quizzes'] });
        }, 4000);
        return () => clearInterval(interval);
    }, [hasGenerating]);

    const quizForm = useForm({
        title: '',
        question_count: '10',
        topic: '',
        types: questionTypes.map((type) => type.value),
    });

    const submitQuiz = () => {
        quizForm.post(base, {
            preserveScroll: true,
            preserveState: false,
        });
    };

    const deleteQuiz = (quizId: number) => {
        if (!window.confirm('Delete this quiz?')) {
            return;
        }
        router.delete(`/quizzes/${quizId}`, {
            preserveScroll: true,
            preserveState: false,
        });
    };

    const toggleType = (value: string) => {
        const types = quizForm.data.types;
        quizForm.setData(
            'types',
            types.includes(value) ? types.filter((type) => type !== value) : [...types, value],
        );
    };

    return (
        <AppLayout title={`Quizzes — ${schoolClass.subjectName}`}>
            <div className="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {schoolClass.termLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            AI Quiz Generator — {schoolClass.subjectCode} ·{' '}
                            {schoolClass.subjectName}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {schoolClass.sectionLabel} &middot; Teacher: {schoolClass.teacherName}
                        </p>
                    </div>
                    <Link href={`/classes/${schoolClass.id}`} className={smallButtonClass}>
                        Back to Class
                    </Link>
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

                <section className={cardClass}>
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">
                        Generate a quiz
                    </h2>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Describe a topic and pick the question types. Generation runs in the
                        background — you can leave this page.
                    </p>

                    <form
                        className="mt-4 space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            submitQuiz();
                        }}
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <Field label="Quiz title" htmlFor="title" error={errors.title}>
                                <input
                                    id="title"
                                    type="text"
                                    required
                                    maxLength={120}
                                    value={quizForm.data.title}
                                    onChange={(e) => quizForm.setData('title', e.target.value)}
                                    placeholder="e.g. Fractions Quiz — Week 3"
                                    className={inputClass}
                                />
                            </Field>
                            <Field
                                label="Number of questions"
                                htmlFor="question_count"
                                error={errors.question_count}
                            >
                                <input
                                    id="question_count"
                                    type="number"
                                    min={1}
                                    max={50}
                                    required
                                    value={quizForm.data.question_count}
                                    onChange={(e) =>
                                        quizForm.setData('question_count', e.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>
                        </div>

                        <Field
                            label="Topic or instructions"
                            htmlFor="topic"
                            error={errors.topic}
                            hint="Optional"
                        >
                            <textarea
                                id="topic"
                                rows={2}
                                maxLength={1000}
                                value={quizForm.data.topic}
                                onChange={(e) => quizForm.setData('topic', e.target.value)}
                                placeholder="e.g. Focus on adding unlike denominators; avoid decimals."
                                className={inputClass}
                            />
                        </Field>

                        <fieldset>
                            <legend className="block text-sm font-medium text-[var(--cp-text)]">
                                Question types
                            </legend>
                            <div className="mt-2 flex flex-wrap gap-4">
                                {questionTypes.map((type) => (
                                    <label
                                        key={type.value}
                                        className="inline-flex items-center gap-2 text-sm text-[var(--cp-text)]"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={quizForm.data.types.includes(type.value)}
                                            onChange={() => toggleType(type.value)}
                                            className="rounded border-[var(--cp-border)]"
                                        />
                                        {type.label}
                                    </label>
                                ))}
                            </div>
                            {(errors.types ??
                                Object.entries(errors).find(([key]) =>
                                    key.startsWith('types.'),
                                )?.[1]) && (
                                <p className="mt-1 text-xs text-[var(--cp-danger-text)]">
                                    {errors.types ??
                                        Object.entries(errors).find(([key]) =>
                                            key.startsWith('types.'),
                                        )?.[1]}
                                </p>
                            )}
                        </fieldset>

                        <button type="submit" className={submitClass}>
                            Generate quiz
                        </button>
                    </form>
                </section>

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Generated quizzes ({quizzes.length})
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Title</th>
                                    <th className="px-4 py-2.5 font-medium">Created by</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="px-4 py-2.5 font-medium">Questions</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {quizzes.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No quizzes generated for this class yet.
                                        </td>
                                    </tr>
                                ) : (
                                    quizzes.map((quiz) => (
                                        <tr key={quiz.id}>
                                            <td className="px-4 py-2.5 font-medium">
                                                <Link
                                                    href={`/quizzes/${quiz.id}`}
                                                    className="text-[var(--cp-primary-text)] hover:underline"
                                                >
                                                    {quiz.title}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {quiz.createdByName ?? '—'}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center rounded-[var(--cp-radius-sm)] border px-2 py-0.5 text-xs font-medium',
                                                        statusBadgeClasses[quiz.status] ??
                                                            'border-[var(--cp-border)] bg-[var(--cp-surface-muted)]',
                                                    )}
                                                >
                                                    {quiz.statusLabel}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {quiz.questionCount}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                {quiz.isReady && (
                                                    <a
                                                        href={`/quizzes/${quiz.id}/print`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className={cn(
                                                            smallButtonClass,
                                                            'mr-1 inline-block',
                                                        )}
                                                    >
                                                        Print
                                                    </a>
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={() => deleteQuiz(quiz.id)}
                                                    className={dangerSmallButtonClass}
                                                >
                                                    Delete
                                                </button>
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
