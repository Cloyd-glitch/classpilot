import SiteLayout from '@/layouts/site-layout';
import { siteFaqs } from '@/lib/site-content';
import { Link } from '@inertiajs/react';
import { useState } from 'react';

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';

export default function FaqPage() {
    const [openFaq, setOpenFaq] = useState<number | null>(0);

    return (
        <SiteLayout
            title="FAQ — ClassPilot"
            description="Answers to common questions about ClassPilot: setup, portals, pricing, data privacy, AI tools, and more."
        >
            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        FAQ
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        Frequently asked questions
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Can't find your answer?{' '}
                        <Link
                            href="/contact"
                            className="text-[var(--cp-primary-text)] hover:underline"
                        >
                            Contact us
                        </Link>
                        .
                    </p>
                </div>

                <div className="mt-10 space-y-3">
                    {siteFaqs.map((faq, index) => (
                        <div key={faq.q} className={cardClass}>
                            <button
                                type="button"
                                className="flex w-full items-center justify-between gap-4 text-left"
                                onClick={() => setOpenFaq(openFaq === index ? null : index)}
                                aria-expanded={openFaq === index}
                            >
                                <span className="text-sm font-semibold text-[var(--cp-text)]">
                                    {faq.q}
                                </span>
                                <span className="text-[var(--cp-text-muted)]" aria-hidden="true">
                                    {openFaq === index ? '−' : '+'}
                                </span>
                            </button>
                            {openFaq === index && (
                                <p className="mt-3 text-sm text-[var(--cp-text-muted)]">{faq.a}</p>
                            )}
                        </div>
                    ))}
                </div>
            </section>
        </SiteLayout>
    );
}
