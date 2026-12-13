import SiteLayout from '@/layouts/site-layout';

const proseClass = 'mt-10 space-y-8 text-sm leading-relaxed text-[var(--cp-text-muted)]';
const h2Class = 'text-lg font-semibold text-[var(--cp-text)]';

export default function PrivacyPage() {
    return (
        <SiteLayout
            title="Privacy Policy — ClassPilot"
            description="How ClassPilot collects, uses, and protects student and school data. Tenant-isolated storage, minimal collection, and no sale of data."
        >
            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Legal
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        Privacy Policy
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Last updated: January 2026
                    </p>
                </div>

                <div className={proseClass}>
                    <div>
                        <h2 className={h2Class}>1. What we collect</h2>
                        <p className="mt-2">
                            <strong className="text-[var(--cp-text)]">Account data:</strong> names,
                            email addresses, and roles for staff, guardians, and students you enter.
                            <br />
                            <strong className="text-[var(--cp-text)]">School data:</strong>{' '}
                            attendance, grades, announcements, calendar events, and uploaded files
                            that your school creates in the platform.
                            <br />
                            <strong className="text-[var(--cp-text)]">Usage data:</strong> basic
                            technical logs (IP address, browser, actions) used for security and
                            audit trails.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>2. How we use it</h2>
                        <p className="mt-2">
                            We use your data only to provide the service: storing records,
                            generating reports, sending notifications your school configures, and
                            improving reliability. We do not sell data, show ads, or use student
                            data to train AI models.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>3. Tenant isolation</h2>
                        <p className="mt-2">
                            Every school is an isolated tenant. Data entered by one school is never
                            visible to another. Access within your tenant is controlled by
                            role-based permissions you configure.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>4. AI processing</h2>
                        <p className="mt-2">
                            When a teacher uses AI features (quiz generation, essay feedback), the
                            relevant text — e.g., a quiz topic or an essay draft — is sent to our AI
                            provider to generate a draft. AI output is always a draft requiring
                            teacher review before students or guardians see it. We do not retain AI
                            inputs beyond what's needed to deliver the feature.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>5. Third parties</h2>
                        <p className="mt-2">
                            We use a small number of subprocessors: a cloud database and hosting
                            provider, Stripe for payments, and an AI provider for AI features. Each
                            processes data only as needed to deliver the service and is bound by
                            contractual confidentiality obligations.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>6. Retention and deletion</h2>
                        <p className="mt-2">
                            Your school controls its data. When you close your account, data is
                            retained for 30 days for export, then permanently deleted. You can
                            request earlier deletion by contacting us. Audit logs are retained for
                            security purposes for up to 12 months.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>7. Your rights</h2>
                        <p className="mt-2">
                            Schools can export their data at any time from Settings → Billing and
                            profile pages. For access, correction, or deletion requests, contact{' '}
                            hello@classpilot.app. We respond within 30 days.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>8. Security</h2>
                        <p className="mt-2">
                            Data is encrypted in transit (TLS) and at rest. Access is restricted by
                            authentication and role-based authorization. Every sensitive action is
                            recorded in an immutable audit log.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>9. Children</h2>
                        <p className="mt-2">
                            ClassPilot is used by schools to manage student records; students access
                            the platform only through accounts their school creates, with
                            age-appropriate, read-only portal views. We do not collect data from
                            children outside the school context.
                        </p>
                    </div>
                    <div>
                        <h2 className={h2Class}>10. Changes</h2>
                        <p className="mt-2">
                            We may update this policy. Material changes will be announced by email
                            or in-app notice at least 14 days before they take effect.
                        </p>
                    </div>
                </div>
            </section>
        </SiteLayout>
    );
}
