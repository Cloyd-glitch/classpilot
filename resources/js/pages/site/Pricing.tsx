import { Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { sitePlans } from '@/lib/site-content';
import { CheckCircle2 } from 'lucide-react';

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const primaryButtonClass =
    'inline-flex items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] px-5 py-2.5 text-sm font-medium text-white hover:bg-[var(--cp-primary-hover)] transition-colors';
const outlineButtonClass =
    'inline-flex items-center justify-center rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] px-5 py-2.5 text-sm font-medium text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)] transition-colors';

export default function PricingPage() {
    return (
        <SiteLayout
            title="Pricing — ClassPilot"
            description="Simple pricing for school administration software. Free starter plan, $29/month school plan, and custom district pricing. No per-student fees."
        >
            <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="mx-auto max-w-2xl text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Pricing
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        Pay for the school, not per student
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Every plan includes attendance, gradebooks, portals, and report cards. AI
                        tools are included on School and above.
                    </p>
                </div>

                <div className="mt-12 grid gap-5 lg:grid-cols-3">
                    {sitePlans.map((plan) => (
                        <div
                            key={plan.name}
                            className={`${cardClass} flex flex-col ${plan.highlight ? 'border-[var(--cp-primary)] ring-1 ring-[var(--cp-primary)]' : ''}`}
                        >
                            {plan.highlight && (
                                <span className="mb-3 inline-flex w-fit rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--cp-primary-text)]">
                                    Most popular
                                </span>
                            )}
                            <h2 className="text-lg font-semibold text-[var(--cp-text)]">
                                {plan.name}
                            </h2>
                            <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                                {plan.description}
                            </p>
                            <p className="mt-4">
                                <span className="text-3xl font-semibold text-[var(--cp-text)]">
                                    {plan.price}
                                </span>
                                <span className="ml-1 text-sm text-[var(--cp-text-muted)]">
                                    / {plan.period}
                                </span>
                            </p>
                            <ul className="mt-5 flex-1 space-y-2">
                                {plan.features.map((feature) => (
                                    <li
                                        key={feature}
                                        className="flex gap-2 text-sm text-[var(--cp-text-muted)]"
                                    >
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[var(--cp-success-text)]" />
                                        {feature}
                                    </li>
                                ))}
                            </ul>
                            <Link
                                href={plan.ctaHref}
                                className={`${plan.highlight ? primaryButtonClass : outlineButtonClass} mt-6`}
                            >
                                {plan.cta}
                            </Link>
                        </div>
                    ))}
                </div>

                <div className="mx-auto mt-14 max-w-3xl rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 text-sm text-[var(--cp-text-muted)]">
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">
                        Billing questions
                    </h2>
                    <p className="mt-2">
                        School plans are billed monthly through Stripe and can be managed any time
                        from Settings → Billing. Cancel anytime — your data stays exportable for 30
                        days. Non-profit and public schools qualify for discounts;{' '}
                        <Link
                            href="/contact"
                            className="text-[var(--cp-primary-text)] hover:underline"
                        >
                            contact us
                        </Link>{' '}
                        to learn more.
                    </p>
                </div>
            </section>
        </SiteLayout>
    );
}
