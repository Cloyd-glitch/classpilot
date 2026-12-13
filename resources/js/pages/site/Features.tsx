import SiteLayout from '@/layouts/site-layout';
import {
    BarChart3,
    Bell,
    CalendarDays,
    ClipboardList,
    FileText,
    GraduationCap,
    ShieldCheck,
    Sparkles,
    Users,
} from 'lucide-react';

const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';

const featureGroups = [
    {
        icon: ClipboardList,
        title: 'Attendance',
        items: [
            'One-screen class roll: present, late, absent, excused',
            'Automatic absence notifications to guardians',
            'Term attendance summaries and rates',
            'Full audit trail of every change',
        ],
    },
    {
        icon: BarChart3,
        title: 'Gradebooks',
        items: [
            'Weighted categories and custom formulas',
            'Excused scores and drop-lowest policies',
            'Computed term grades per subject',
            'Printable quizzes with answer keys',
        ],
    },
    {
        icon: Users,
        title: 'Portals',
        items: [
            'Read-only parent and student views',
            'Published grades and attendance history',
            'School announcements and calendar',
            'PDF report card downloads',
        ],
    },
    {
        icon: GraduationCap,
        title: 'Academics',
        items: [
            'School years, terms, grade levels, sections',
            'Subject and class scheduling',
            'CSV student import with row-level validation',
            'Guardians linked to multiple children',
        ],
    },
    {
        icon: Sparkles,
        title: 'AI tools',
        items: [
            'Quiz generation from a topic description',
            'Essay rubric feedback for teachers',
            'Teacher-approved drafts only',
            'Clear limits — nothing auto-publishes',
        ],
    },
    {
        icon: ShieldCheck,
        title: 'Trust & tenancy',
        items: [
            'Every school is an isolated tenant',
            'Role-based access for every screen',
            'Immutable audit log',
            'Your data exportable anytime',
        ],
    },
];

export default function FeaturesPage() {
    return (
        <SiteLayout
            title="Features — ClassPilot"
            description="Attendance, gradebooks, portals, academics setup, AI-assisted tools, and tenant-isolated security — everything a small school runs on."
        >
            <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
                <div className="mx-auto max-w-2xl text-center">
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Features
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[var(--cp-text)] sm:text-4xl">
                        The complete toolkit for a small school
                    </h1>
                    <p className="mt-3 text-base text-[var(--cp-text-muted)]">
                        Every feature is designed to remove manual work — not add another system to
                        babysit.
                    </p>
                </div>

                <div className="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {featureGroups.map((group) => (
                        <div key={group.title} className={cardClass}>
                            <group.icon className="h-6 w-6 text-[var(--cp-primary-text)]" />
                            <h2 className="mt-3 text-base font-semibold text-[var(--cp-text)]">
                                {group.title}
                            </h2>
                            <ul className="mt-3 space-y-2">
                                {group.items.map((item) => (
                                    <li key={item} className="text-sm text-[var(--cp-text-muted)]">
                                        {item}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>

                <div className="mx-auto mt-14 grid max-w-4xl gap-5 sm:grid-cols-3">
                    {[
                        {
                            icon: Bell,
                            title: 'Communication',
                            body: 'Pinned announcements, audience targeting, optional email digests, and a shared school calendar.',
                        },
                        {
                            icon: FileText,
                            title: 'Reports',
                            body: 'Term report cards and attendance summaries as downloadable PDFs, generated from your real data.',
                        },
                        {
                            icon: CalendarDays,
                            title: 'Scheduling',
                            body: 'Classes, sections, and terms organized around your actual academic calendar — including recurrence.',
                        },
                    ].map((item) => (
                        <div key={item.title} className={cardClass}>
                            <item.icon className="h-6 w-6 text-[var(--cp-primary-text)]" />
                            <h2 className="mt-3 text-base font-semibold text-[var(--cp-text)]">
                                {item.title}
                            </h2>
                            <p className="mt-2 text-sm text-[var(--cp-text-muted)]">{item.body}</p>
                        </div>
                    ))}
                </div>
            </section>
        </SiteLayout>
    );
}
