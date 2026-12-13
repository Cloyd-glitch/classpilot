import SiteLayout from '@/layouts/site-layout';

const proseClass = 'mt-10 space-y-8 text-sm leading-relaxed text-[var(--cp-text-muted)]';
const h2Class = 'text-lg font-semibold text-[var(--cp-text)]';

export default function TermsPage() {
    return (
        <SiteLayout
            title="Terms of Service — ClassPilot"
            description="ClassPilot terms of service — the agreement between your school and ClassPilot for using the platform."
        >
            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Legal
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        Terms of Service
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Last updated: January 2026
                    </p>
                </div>

                <div className={proseClass}>
                    <div>
                        <h2 className={h2Class}>1. The service</h2>
                        <p className="mt-2">
                            ClassPilot is school administration software provided on a subscription
                            basis. By creating an account or using the service, your school agrees
                            to these terms on behalf of its staff, students, and guardians.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>2. Accounts and responsibilities</h2>
                        <p className="mt-2">
                            You are responsible for the accuracy of the data you enter — student
                            records, grades, attendance, and guardian contacts. You are responsible
                            for managing user accounts and access within your tenant. You must have
                            the legal authority to store the student data you upload.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>3. Acceptable use</h2>
                        <p className="mt-2">
                            Do not attempt to access another school's data, probe or disrupt the
                            service, or use the platform for unlawful purposes. AI-generated content
                            (quizzes, essay feedback) is a teacher aid — you remain responsible for
                            reviewing and approving anything shown to students or guardians.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>4. Billing</h2>
                        <p className="mt-2">
                            Paid plans are billed monthly through Stripe. You may cancel at any
                            time; access continues to the end of the billing period. We may change
                            pricing with 30 days' notice to existing subscribers.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>5. Availability</h2>
                        <p className="mt-2">
                            We aim for high availability but do not guarantee uninterrupted service.
                            Scheduled maintenance will be announced in advance where possible. Your
                            data remains exportable regardless of service status.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>6. Termination</h2>
                        <p className="mt-2">
                            You may close your account at any time from Settings → Billing. We may
                            suspend accounts that violate these terms. On termination, we retain
                            your data for 30 days so you can export it, then delete it.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>7. Liability</h2>
                        <p className="mt-2">
                            The service is provided "as is." To the extent permitted by law, our
                            liability is limited to the fees you paid in the preceding 12 months.
                            ClassPilot is not liable for decisions made using AI-generated drafts
                            that were published without teacher review.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>8. Changes</h2>
                        <p className="mt-2">
                            We may update these terms. Material changes will be announced by email
                            or in-app notice at least 14 days before they take effect.
                        </p>
                    </div>
                </div>
            </section>
        </SiteLayout>
    );
}
