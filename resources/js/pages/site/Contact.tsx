import SiteLayout from '@/layouts/site-layout';
import { Mail, MessageSquare } from 'lucide-react';

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';

export default function ContactPage() {
    return (
        <SiteLayout
            title="Contact — ClassPilot"
            description="Get in touch with the ClassPilot team for sales, support, onboarding, or privacy questions."
        >
            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Contact
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        Talk to a human
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Questions about plans, onboarding, data privacy, or a pilot for your school
                        — we reply within one business day.
                    </p>
                </div>

                <div className="mt-10 grid gap-5 sm:grid-cols-2">
                    <a
                        href="mailto:hello@classpilot.app?subject=ClassPilot%20inquiry"
                        className={`${cardClass} block transition-colors hover:border-[var(--cp-border-strong)]`}
                    >
                        <Mail className="h-6 w-6 text-[var(--cp-primary-text)]" />
                        <h2 className="mt-3 text-base font-semibold text-[var(--cp-text)]">
                            Email us
                        </h2>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            hello@classpilot.app
                        </p>
                        <p className="mt-3 text-sm text-[var(--cp-primary-text)]">
                            Send a message →
                        </p>
                    </a>
                    <div className={cardClass}>
                        <MessageSquare className="h-6 w-6 text-[var(--cp-primary-text)]" />
                        <h2 className="mt-3 text-base font-semibold text-[var(--cp-text)]">
                            Already a customer?
                        </h2>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            Sign in and use the in-app help links, or email us from your school
                            admin account so we can verify your tenant.
                        </p>
                        <a
                            href="/login"
                            className="mt-3 inline-block text-sm text-[var(--cp-primary-text)] hover:underline"
                        >
                            Sign in →
                        </a>
                    </div>
                </div>

                <div className={`${cardClass} mt-5`}>
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">
                        What to include
                    </h2>
                    <ul className="mt-3 list-inside list-disc space-y-1.5 text-sm text-[var(--cp-text-muted)]">
                        <li>Your school name and approximate size (students, staff)</li>
                        <li>What you're trying to replace (spreadsheets, paper, another tool)</li>
                        <li>Any timeline or pilot dates you're working toward</li>
                    </ul>
                </div>
            </section>
        </SiteLayout>
    );
}
