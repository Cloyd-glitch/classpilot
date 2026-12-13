import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';

interface BillingShowProps extends PageProps {
    schoolName: string;
    planName: string | null;
    canCheckout: boolean;
    subscription: {
        statusLabel: string;
        statusTone: 'success' | 'danger' | 'muted';
        detail: string;
    } | null;
    hasStripeCustomer: boolean;
    billingMessage: string | null;
    invoices: {
        date: string;
        total: string;
        url: string | null;
    }[];
}

const cardClass =
    'rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer';

const toneClasses: Record<string, string> = {
    success: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-text)]',
    danger: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-text)]',
    muted: 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)]',
};

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export default function BillingShow({
    schoolName,
    planName,
    canCheckout,
    subscription,
    hasStripeCustomer,
    billingMessage,
    invoices,
}: BillingShowProps) {
    return (
        <AppLayout title="Billing">
            <div className="mx-auto max-w-2xl px-4 py-8 sm:px-6">
                <section className={cardClass}>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        Billing
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Manage the subscription for {schoolName}.
                    </p>

                    <div className="mt-6 flex items-center justify-between gap-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-4 py-3">
                        <div>
                            <p className="text-sm font-medium text-[var(--cp-text)]">
                                {planName ?? 'Subscription'}
                            </p>
                            <p className="text-xs text-[var(--cp-text-muted)]">
                                {subscription?.detail ?? 'Not subscribed yet'}
                            </p>
                        </div>
                        <span
                            className={`inline-flex items-center rounded-[var(--cp-radius-sm)] border px-2.5 py-0.5 text-xs font-medium ${toneClasses[subscription?.statusTone ?? 'muted']}`}
                        >
                            {subscription?.statusLabel ?? 'No subscription'}
                        </span>
                    </div>

                    {billingMessage && (
                        <p className="mt-4 text-sm text-[var(--cp-text-muted)]">{billingMessage}</p>
                    )}

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        {subscription === null ? (
                            canCheckout ? (
                                <form method="POST" action="/settings/billing/checkout">
                                    <input type="hidden" name="_token" value={csrfToken()} />
                                    <button type="submit" className={submitClass}>
                                        Subscribe with Stripe
                                    </button>
                                </form>
                            ) : (
                                <p className="text-sm text-[var(--cp-text-muted)]">
                                    Online billing is not configured yet. Contact support to
                                    activate your plan.
                                </p>
                            )
                        ) : (
                            hasStripeCustomer && (
                                <form method="POST" action="/settings/billing/portal">
                                    <input type="hidden" name="_token" value={csrfToken()} />
                                    <button type="submit" className={submitClass}>
                                        Manage billing on Stripe
                                    </button>
                                </form>
                            )
                        )}
                    </div>
                </section>

                {invoices.length > 0 && (
                    <section className={`${cardClass} mt-6`}>
                        <h2 className="text-lg font-semibold tracking-tight text-[var(--cp-text)]">
                            Invoices
                        </h2>
                        <ul className="mt-4 divide-y divide-[var(--cp-border)]">
                            {invoices.map((invoice, index) => (
                                <li
                                    key={index}
                                    className="flex items-center justify-between gap-4 py-3 text-sm"
                                >
                                    <span className="text-[var(--cp-text)]">{invoice.date}</span>
                                    <span className="text-[var(--cp-text-muted)]">
                                        {invoice.total}
                                    </span>
                                    {invoice.url ? (
                                        <a
                                            href={invoice.url}
                                            className="text-[var(--cp-primary-text)] hover:underline"
                                        >
                                            View
                                        </a>
                                    ) : (
                                        <span
                                            className="text-[var(--cp-text-muted)]"
                                            aria-disabled="true"
                                        >
                                            View
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
