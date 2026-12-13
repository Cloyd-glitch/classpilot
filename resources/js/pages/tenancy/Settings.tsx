import { useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';
import { Field } from '@/components/app/form-field';

interface TenancySettingsProps extends PageProps {
    school: {
        id: number;
        name: string;
        slug: string;
        slugDisplay: string;
        timezone: string;
    };
    timezones: string[];
    formula: {
        name: string;
        computationMode: string;
        computationModeOptions: { value: string; label: string }[];
        missingScorePolicy: string;
        missingScorePolicyOptions: { value: string; label: string }[];
        roundPrecision: number;
    };
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const selectClass = inputClass.replace('text-base', 'text-sm');
const cardClass =
    'rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8';
const primaryButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const secondaryButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer disabled:opacity-60';

export default function TenancySettings({ school, timezones, formula }: TenancySettingsProps) {
    const { errors, flash } = usePage<TenancySettingsProps>().props;

    const settingsForm = useForm({
        name: school.name,
        timezone: school.timezone,
    });

    const formulaForm = useForm({
        name: formula.name,
        computation_mode: formula.computationMode,
        missing_score_policy: formula.missingScorePolicy,
        round_precision: String(formula.roundPrecision),
    });

    return (
        <AppLayout title="School Settings">
            <div className="mx-auto max-w-2xl space-y-6 px-4 py-8 sm:px-6">
                <section className={cardClass}>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        School settings
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Update basic profile and timezone settings for {school.name}.
                    </p>

                    {flash.status && (
                        <div
                            role="status"
                            className="mt-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]"
                        >
                            {flash.status}
                        </div>
                    )}

                    <form
                        className="mt-6 space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            settingsForm.patch('/settings/school', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <Field label="School name" htmlFor="name" error={errors.name}>
                            <input
                                id="name"
                                type="text"
                                required
                                value={settingsForm.data.name}
                                onChange={(e) => settingsForm.setData('name', e.target.value)}
                                className={inputClass}
                            />
                        </Field>

                        <Field label="Subdomain" htmlFor="slug_display">
                            <input
                                id="slug_display"
                                type="text"
                                value={school.slugDisplay}
                                disabled
                                className="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-3 py-2 text-base text-[var(--cp-text-muted)]"
                            />
                        </Field>

                        <Field label="Timezone" htmlFor="timezone" error={errors.timezone}>
                            <select
                                id="timezone"
                                required
                                value={settingsForm.data.timezone}
                                onChange={(e) => settingsForm.setData('timezone', e.target.value)}
                                className={selectClass}
                            >
                                {timezones.map((tz) => (
                                    <option key={tz} value={tz}>
                                        {tz}
                                    </option>
                                ))}
                            </select>
                        </Field>

                        <button
                            type="submit"
                            className={primaryButtonClass}
                            disabled={settingsForm.processing}
                        >
                            Save settings
                        </button>
                    </form>
                </section>

                <section className={cardClass}>
                    <h2 className="text-lg font-semibold tracking-tight text-[var(--cp-text)]">
                        Default Term-Grade Formula
                    </h2>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        School-wide default calculation applied to classes unless a class overrides
                        it.
                    </p>

                    <form
                        className="mt-5 space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            formulaForm.patch('/settings/school/formula', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <Field label="Formula label" htmlFor="formula_name">
                            <input
                                id="formula_name"
                                type="text"
                                required
                                value={formulaForm.data.name}
                                onChange={(e) => formulaForm.setData('name', e.target.value)}
                                className={inputClass}
                            />
                        </Field>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <Field
                                label="Computation Mode"
                                htmlFor="computation_mode"
                                error={errors.computation_mode}
                            >
                                <select
                                    id="computation_mode"
                                    value={formulaForm.data.computation_mode}
                                    onChange={(e) =>
                                        formulaForm.setData('computation_mode', e.target.value)
                                    }
                                    className={selectClass}
                                >
                                    {formula.computationModeOptions.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field
                                label="Missing Score Policy"
                                htmlFor="missing_score_policy"
                                error={errors.missing_score_policy}
                            >
                                <select
                                    id="missing_score_policy"
                                    value={formulaForm.data.missing_score_policy}
                                    onChange={(e) =>
                                        formulaForm.setData('missing_score_policy', e.target.value)
                                    }
                                    className={selectClass}
                                >
                                    {formula.missingScorePolicyOptions.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field
                                label="Rounding Decimals"
                                htmlFor="round_precision"
                                error={errors.round_precision}
                            >
                                <input
                                    id="round_precision"
                                    type="number"
                                    min={0}
                                    max={4}
                                    required
                                    value={formulaForm.data.round_precision}
                                    onChange={(e) =>
                                        formulaForm.setData('round_precision', e.target.value)
                                    }
                                    className={selectClass}
                                />
                            </Field>
                        </div>

                        <button
                            type="submit"
                            className={secondaryButtonClass}
                            disabled={formulaForm.processing}
                        >
                            Save Default Formula
                        </button>
                    </form>
                </section>
            </div>
        </AppLayout>
    );
}
