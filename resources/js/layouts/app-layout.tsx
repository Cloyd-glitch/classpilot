import type { ReactNode } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { SidebarBrand, SidebarNav } from '@/components/app/sidebar';
import { Topbar } from '@/components/app/topbar';
import { AppFooter } from '@/components/app/footer';
import type { SharedData } from '@/types';

export default function AppLayout({ title, children }: { title?: string; children: ReactNode }) {
    const { auth, school, nav, billing } = usePage<SharedData>().props;

    if (!auth.user) {
        return (
            <>
                <Head {...(title ? { title } : {})} />
                <div className="min-h-screen bg-[var(--cp-bg)] text-[var(--cp-text)]">
                    {children}
                </div>
            </>
        );
    }

    return (
        <div className="flex min-h-screen bg-[var(--cp-bg)] text-[var(--cp-text)]">
            <Head {...(title ? { title } : {})} />
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-[var(--cp-radius-sm)] focus:bg-[var(--cp-primary)] focus:px-4 focus:py-2 focus:text-white"
            >
                Skip to content
            </a>

            <aside className="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col border-r border-[var(--cp-border)] bg-[var(--cp-surface)] lg:flex">
                <SidebarBrand schoolName={school?.name ?? 'ClassPilot'} />
                <SidebarNav items={nav} />
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                {billing.warning && billing.url && (
                    <div className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-4 py-3 text-sm text-[var(--cp-text)] sm:px-6">
                        This school does not have an active subscription.{' '}
                        <a
                            href={billing.url}
                            className="font-medium text-[var(--cp-primary-text)] hover:underline"
                        >
                            Review billing
                        </a>
                        .
                    </div>
                )}
                <Topbar nav={nav} user={auth.user} schoolName={school?.name ?? 'ClassPilot'} />
                <main id="main-content" className="flex-1">
                    {children}
                </main>
                <AppFooter />
            </div>

            <Toaster position="bottom-right" />
        </div>
    );
}
