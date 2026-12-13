import { Link, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Field } from '@/components/app/form-field';

interface EssaysCreateProps extends PageProps {
    schoolClass: {
        id: number;
        subjectCode: string;
        subjectName: string;
        termLabel: string;
        sectionLabel: string;
        teacherName: string;
    };
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const outlineButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]';

export default function EssaysCreate({ schoolClass }: EssaysCreateProps) {
    const { errors } = usePage<EssaysCreateProps>().props;

    const form = useForm({
        essay_text: '',
        focus: '',
    });

    const submit = () => {
        form.post(`/classes/${schoolClass.id}/essay-review`, {
            preserveScroll: true,
        });
    };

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
                    <Link href={`/classes/${schoolClass.id}`} className={outlineButtonClass}>
                        Back to Class
                    </Link>
                </div>

                <section className={cardClass}>
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">
                        Paste an essay for feedback
                    </h2>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        The AI returns rubric scores and comments to help you grade faster. It is a
                        suggestion tool — always review the essay yourself before recording a grade.
                        Reviews are not saved.
                    </p>

                    {errors.review && (
                        <p className="mt-3 text-sm text-[var(--cp-danger-text)]">{errors.review}</p>
                    )}

                    <form
                        className="mt-4 space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            submit();
                        }}
                    >
                        <Field label="Essay text" htmlFor="essay_text" error={errors.essay_text}>
                            <textarea
                                id="essay_text"
                                rows={14}
                                required
                                minLength={50}
                                maxLength={50000}
                                value={form.data.essay_text}
                                onChange={(e) => form.setData('essay_text', e.target.value)}
                                placeholder="Paste the student's essay here..."
                                className={`${inputClass} font-mono`}
                            />
                        </Field>

                        <Field
                            label="Focus or instructions"
                            htmlFor="focus"
                            error={errors.focus}
                            hint="Optional"
                        >
                            <input
                                id="focus"
                                type="text"
                                maxLength={500}
                                value={form.data.focus}
                                onChange={(e) => form.setData('focus', e.target.value)}
                                placeholder="e.g. This was a timed persuasive essay; weigh argument strength over mechanics."
                                className={inputClass}
                            />
                        </Field>

                        <button type="submit" className={submitClass} disabled={form.processing}>
                            {form.processing ? 'Reviewing…' : 'Get AI feedback'}
                        </button>
                        <span className="ml-2 text-xs text-[var(--cp-text-muted)]">
                            This may take up to a minute for longer essays.
                        </span>
                    </form>
                </section>
            </div>
        </AppLayout>
    );
}
