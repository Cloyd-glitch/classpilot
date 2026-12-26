import type { PageProps } from '@inertiajs/core';
import { Link } from '@inertiajs/react';
import { CalendarDays, Users, MailWarning } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import { StatCard } from '@/components/app/feedback';
import { CampusPanel } from '@/components/app/campus-panel';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

interface DashboardData {
    roleLabel: string;
    schoolName: string | null;
    schoolSlug: string | null;
    timezone: string;
    activeMembersCount: number;
    pendingInvitationsCount: number | null;
    canManageTeam: boolean;
    canViewPortal: boolean;
    isParent: boolean;
    portalStudentsCount: number;
    portal: {
        studentId: number;
        studentName: string;
        enrolledCount: number;
        attendanceRate: number | null;
    } | null;
    events: {
        title: string;
        category: string;
        categoryLabel: string;
        startsAt: string;
        location: string | null;
        scope: string;
    }[];
    announcements: {
        title: string;
        body: string;
        isPinned: boolean;
        audience: string;
        author: string;
    }[];
}

const categoryTones: Record<string, string> = {
    school_event:
        'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]',
    holiday: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]',
    exam: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]',
    class_session: 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text)]',
    meeting: 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning-text)]',
};

function CategoryBadge({ category, label }: { category: string; label: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-[var(--cp-radius-sm)] border px-2 py-0.5 text-xs font-medium',
                categoryTones[category] ?? categoryTones.school_event,
            )}
        >
            {label}
        </span>
    );
}

export default function Dashboard({ dashboard }: PageProps & { dashboard: DashboardData }) {
    return (
        <AppLayout title="Dashboard">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            {dashboard.schoolName ?? 'Dashboard'}
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {dashboard.roleLabel}
                            {dashboard.schoolSlug ? ` · ${dashboard.schoolSlug}` : ''}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {dashboard.canManageTeam ? (
                            <>
                                <Button asChild>
                                    <Link href="/team">Manage team</Link>
                                </Button>
                                <Button asChild variant="secondary">
                                    <Link href="/settings/school">School settings</Link>
                                </Button>
                            </>
                        ) : null}
                        {dashboard.canViewPortal ? (
                            <Button asChild>
                                <Link href="/portal">
                                    {dashboard.isParent ? 'Open Family Portal' : 'Open My Portal'}
                                </Link>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <CampusPanel />

                {dashboard.portal ? (
                    <section className="flex flex-wrap items-center justify-between gap-4 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                        <div>
                            <p className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                                {dashboard.isParent
                                    ? 'Family Academic Snapshot'
                                    : 'Your Academic Snapshot'}
                            </p>
                            <h2 className="mt-1 text-base font-semibold text-[var(--cp-text)]">
                                {dashboard.portal.studentName}
                                {dashboard.portalStudentsCount > 1 ? (
                                    <span className="text-xs font-normal text-[var(--cp-text-muted)]">
                                        {' '}
                                        + {dashboard.portalStudentsCount - 1} more linked child(ren)
                                    </span>
                                ) : null}
                            </h2>
                            <p className="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                                Enrolled classes: {dashboard.portal.enrolledCount}
                                {' · '}Attendance rate:{' '}
                                {dashboard.portal.attendanceRate !== null
                                    ? `${dashboard.portal.attendanceRate}%`
                                    : 'No attendance recorded'}
                            </p>
                        </div>
                        <Button asChild variant="secondary">
                            <Link href={`/portal?student_id=${dashboard.portal.studentId}`}>
                                View Grades & Attendance
                            </Link>
                        </Button>
                    </section>
                ) : null}

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <StatCard
                        label="Your Role"
                        value={dashboard.roleLabel}
                        hint={dashboard.schoolSlug ? `Timezone: ${dashboard.timezone}` : undefined}
                    />
                    <StatCard
                        label="Active Members"
                        value={dashboard.activeMembersCount}
                        hint={`Timezone: ${dashboard.timezone}`}
                        icon={<Users className="h-4 w-4" />}
                    />
                    <StatCard
                        label="Pending Invitations"
                        value={dashboard.pendingInvitationsCount ?? '—'}
                        hint={
                            dashboard.pendingInvitationsCount !== null
                                ? 'Awaiting acceptance'
                                : 'Managed by school admin'
                        }
                        icon={<MailWarning className="h-4 w-4" />}
                    />
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                        <div className="flex items-center justify-between gap-2 border-b border-[var(--cp-border)] px-5 py-4">
                            <h2 className="flex items-center gap-2 text-base font-semibold text-[var(--cp-text)]">
                                <CalendarDays
                                    className="h-4 w-4 text-[var(--cp-text-muted)]"
                                    aria-hidden="true"
                                />
                                Upcoming Events (Next 14 Days)
                            </h2>
                            <Link
                                href="/calendar"
                                className="text-xs font-medium text-[var(--cp-primary-text)] hover:underline"
                            >
                                Open Calendar
                            </Link>
                        </div>
                        <div className="divide-y divide-[var(--cp-border)]">
                            {dashboard.events.length === 0 ? (
                                <p className="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                                    No scheduled events in the next 14 days.
                                </p>
                            ) : (
                                dashboard.events.map((event) => (
                                    <div
                                        key={`${event.title}-${event.startsAt}`}
                                        className="flex items-start justify-between gap-3 px-5 py-3.5"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <CategoryBadge
                                                    category={event.category}
                                                    label={event.categoryLabel}
                                                />
                                                <span className="truncate text-sm font-medium text-[var(--cp-text)]">
                                                    {event.title}
                                                </span>
                                            </div>
                                            <p className="text-xs text-[var(--cp-text-muted)]">
                                                {event.startsAt}
                                                {event.location
                                                    ? ` · ${event.location}`
                                                    : ''} · {event.scope}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                        <div className="flex items-center justify-between gap-2 border-b border-[var(--cp-border)] px-5 py-4">
                            <h2 className="text-base font-semibold text-[var(--cp-text)]">
                                Latest Announcements
                            </h2>
                            <Link
                                href="/announcements"
                                className="text-xs font-medium text-[var(--cp-primary-text)] hover:underline"
                            >
                                View All
                            </Link>
                        </div>
                        <div className="divide-y divide-[var(--cp-border)]">
                            {dashboard.announcements.length === 0 ? (
                                <p className="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                                    No announcements posted yet.
                                </p>
                            ) : (
                                dashboard.announcements.map((announcement) => (
                                    <article
                                        key={announcement.title}
                                        className="space-y-1 px-5 py-3.5"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            {announcement.isPinned ? (
                                                <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-warning-soft)] px-2 py-0.5 text-xs font-medium text-[var(--cp-warning-text)]">
                                                    Pinned
                                                </span>
                                            ) : null}
                                            <h3 className="text-sm font-medium text-[var(--cp-text)]">
                                                {announcement.title}
                                            </h3>
                                        </div>
                                        <p className="line-clamp-2 text-xs text-[var(--cp-text-muted)]">
                                            {announcement.body}
                                        </p>
                                        <p className="text-xs text-[var(--cp-text-muted)]">
                                            {announcement.audience} · {announcement.author}
                                        </p>
                                    </article>
                                ))
                            )}
                        </div>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
