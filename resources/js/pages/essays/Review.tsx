import { Link } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';

interface ReviewDimension {
    key: string;
    label: string;
    score: number;
    comment: string;
}

interface EssayReview {
    overall_score: number;
    summary: string;
    strengths: string[];
    improvements: string[];
    dimensions: ReviewDimension[];
}

interface EssaysReviewProps extends PageProps {
    schoolClass: {
        id: number;
        subjectCode: string;
        subjectName: string;
        termLabel: string;
        sectionLabel: string;
        teacherName: string;
    };
    essayText: string;
    focus: string | null;
    review: EssayReview;
}

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const outlineButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';

const formatScore = (score: number) => score.toFixed(1);

function StringList({ items, emptyText }: { items: string[]; emptyText: string }) {
    if (items.length === 0) {
        return <li className="list-none text-[var(--cp-text-muted)]">{emptyText}</li>;
    }
    return (
        <>
            {items.map((item, index) => (
                <li key={index}>{item}</li>
            ))}
        </>
    );
}

export default function EssaysReview({ schoolClass, essayText, focus, review }: EssaysReviewProps) {
    return (
        <AppLayout title={`Essay Review — ${schoolClass.subjectName}`}>
            <div className="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                            {schoolClass.termLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            AI Essay Review — {schoolClass.subjectCode} · {schoolClass.subjectName}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {schoolClass.sectionLabel} &middot; Teacher: {schoolClass.teacherName}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href={`/classes/${schoolClass.id}/essay-review`}
                            className={outlineButtonClass}
                        >
                            Review another essay
                        </Link>
                        <Link href={`/classes/${schoolClass.id}`} className={outlineButtonClass}>
                            Back to Class
                        </Link>
                    </div>
                </div>

                <section className={cardClass}>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Overall assessment
                        </h2>
                        <span className="inline-flex items-center rounded-[var(--cp-radius-sm)] border border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] px-3 py-1 text-sm font-semibold text-[var(--cp-primary-text)]">
                            {formatScore(review.overall_score)} / 5.0
                        </span>
                    </div>
                    <p className="mt-3 text-sm text-[var(--cp-text)]">{review.summary}</p>
                    {focus && (
                        <p className="mt-2 text-xs text-[var(--cp-text-muted)]">
                            Teacher focus applied: {focus}
                        </p>
                    )}
                </section>

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">Rubric</h2>
                    </div>
                    <div className="divide-y divide-[var(--cp-border)]">
                        {review.dimensions.map((dimension) => (
                            <div key={dimension.key} className="px-5 py-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="text-sm font-medium text-[var(--cp-text)]">
                                        {dimension.label}
                                    </h3>
                                    <span className="text-sm font-semibold text-[var(--cp-text-muted)]">
                                        {formatScore(dimension.score)} / 5
                                    </span>
                                </div>
                                <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[var(--cp-surface-muted)]">
                                    <div
                                        className="h-full rounded-full bg-[var(--cp-primary)]"
                                        style={{
                                            width: `${(dimension.score / 5) * 100}%`,
                                        }}
                                    />
                                </div>
                                <p className="mt-2 text-sm text-[var(--cp-text-muted)]">
                                    {dimension.comment}
                                </p>
                            </div>
                        ))}
                    </div>
                </section>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <section className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-success-soft)] p-5">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">Strengths</h2>
                        <ul className="mt-3 list-inside list-disc space-y-1.5 text-sm text-[var(--cp-text)]">
                            <StringList items={review.strengths} emptyText="None identified." />
                        </ul>
                    </section>
                    <section className={cardClass}>
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Suggested improvements
                        </h2>
                        <ul className="mt-3 list-inside list-disc space-y-1.5 text-sm text-[var(--cp-text)]">
                            <StringList items={review.improvements} emptyText="None identified." />
                        </ul>
                    </section>
                </div>

                <section className={cardClass}>
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">
                        Essay reviewed
                    </h2>
                    <pre className="mt-3 whitespace-pre-wrap font-sans text-sm text-[var(--cp-text-muted)]">
                        {essayText}
                    </pre>
                </section>
            </div>
        </AppLayout>
    );
}
