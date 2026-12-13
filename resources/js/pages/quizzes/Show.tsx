import { Link, router } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useEffect } from 'react';
import AppLayout from '@/layouts/app-layout';

interface QuizQuestion {
    id: number;
    prompt: string;
    type: string;
    typeLabel: string;
    options: string[];
    correctAnswer: string | null;
    explanation: string | null;
}

interface QuizShowProps extends PageProps {
    quiz: {
        id: number;
        title: string;
        topic: string | null;
        status: string;
        statusLabel: string;
        isInProgress: boolean;
        isFailed: boolean;
        isReady: boolean;
        errorMessage: string | null;
        schoolClassId: number;
        yearName: string | null;
        subjectName: string;
        sectionName: string;
        questions: QuizQuestion[];
    };
}

const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]';
const outlineButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';

export default function QuizShow({ quiz }: QuizShowProps) {
    useEffect(() => {
        if (!quiz.isInProgress) {
            return;
        }
        const interval = setInterval(() => {
            router.reload({ only: ['quiz'] });
        }, 3000);
        return () => clearInterval(interval);
    }, [quiz.isInProgress]);

    return (
        <AppLayout title={quiz.title}>
            <div className="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {quiz.yearName ?? ''}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            {quiz.title}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {quiz.subjectName} · {quiz.sectionName}
                            {quiz.topic && <> &middot; {quiz.topic}</>}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {quiz.isReady && (
                            <a
                                href={`/quizzes/${quiz.id}/print`}
                                target="_blank"
                                rel="noreferrer"
                                className={submitClass}
                            >
                                Print quiz
                            </a>
                        )}
                        <Link
                            href={`/classes/${quiz.schoolClassId}/quizzes`}
                            className={outlineButtonClass}
                        >
                            Back
                        </Link>
                    </div>
                </div>

                {quiz.isInProgress ? (
                    <div className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-4 py-3 text-sm text-[var(--cp-text-muted)]">
                        This quiz is still being generated ({quiz.statusLabel}). This page will
                        update automatically.
                    </div>
                ) : quiz.isFailed ? (
                    <div className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-text)]">
                        {quiz.errorMessage ?? 'Quiz generation failed.'}
                    </div>
                ) : (
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Questions &amp; answer key
                        </h2>
                        <ol className="mt-4 space-y-5">
                            {quiz.questions.map((question, index) => {
                                const letterFor = (optionIndex: number) =>
                                    String.fromCharCode(65 + optionIndex);
                                return (
                                    <li
                                        key={question.id}
                                        className="border-b border-[var(--cp-border)] pb-4 last:border-0"
                                    >
                                        <div className="flex items-start gap-3">
                                            <span className="shrink-0 text-sm font-semibold text-[var(--cp-text-muted)]">
                                                {index + 1}.
                                            </span>
                                            <div className="flex-1">
                                                <p className="text-sm font-medium text-[var(--cp-text)]">
                                                    {question.prompt}
                                                </p>
                                                {question.type === 'multiple_choice' &&
                                                    question.options.length > 0 && (
                                                        <ul className="mt-2 space-y-1">
                                                            {question.options.map(
                                                                (option, optionIndex) => {
                                                                    const letter =
                                                                        letterFor(optionIndex);
                                                                    const isCorrect =
                                                                        question.correctAnswer ===
                                                                        letter;
                                                                    return (
                                                                        <li
                                                                            key={optionIndex}
                                                                            className={`text-sm ${isCorrect ? 'font-semibold text-[var(--cp-success-text)]' : 'text-[var(--cp-text-muted)]'}`}
                                                                        >
                                                                            {letter}. {option}
                                                                            {isCorrect && (
                                                                                <span className="text-xs">
                                                                                    {' '}
                                                                                    ✓
                                                                                </span>
                                                                            )}
                                                                        </li>
                                                                    );
                                                                },
                                                            )}
                                                        </ul>
                                                    )}
                                                {question.type === 'true_false' && (
                                                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                                                        True &nbsp;/&nbsp; False
                                                    </p>
                                                )}
                                                <p className="mt-2 text-xs text-[var(--cp-text-muted)]">
                                                    Answer:{' '}
                                                    <span className="font-medium text-[var(--cp-text)]">
                                                        {question.correctAnswer ?? '—'}
                                                    </span>
                                                    {question.explanation && (
                                                        <> &middot; {question.explanation}</>
                                                    )}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
