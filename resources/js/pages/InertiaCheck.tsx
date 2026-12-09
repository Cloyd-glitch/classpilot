import type { PageProps } from '@inertiajs/core';

export default function InertiaCheck({ auth, school, flash }: PageProps) {
    return (
        <main className="mx-auto flex min-h-screen max-w-2xl flex-col justify-center gap-6 p-8">
            <h1 className="text-2xl font-semibold text-[var(--cp-text)]">
                Inertia + React scaffold is working
            </h1>
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                <dt className="text-[var(--cp-text-muted)]">Signed in as</dt>
                <dd className="text-[var(--cp-text)]">{auth.user?.name ?? 'guest'}</dd>
                <dt className="text-[var(--cp-text-muted)]">School</dt>
                <dd className="text-[var(--cp-text)]">{school?.name ?? 'none'}</dd>
                <dt className="text-[var(--cp-text-muted)]">Flash</dt>
                <dd className="text-[var(--cp-text)]">{flash.status ?? 'none'}</dd>
            </dl>
            <p className="text-sm text-[var(--cp-text-muted)]">
                This page only proves the Inertia/React/TypeScript pipeline renders. The app shell
                is exercised by the dashboard.
            </p>
        </main>
    );
}
