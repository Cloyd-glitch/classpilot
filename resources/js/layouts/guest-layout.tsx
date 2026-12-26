import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { ThemeToggle } from '@/components/app/theme-toggle';

export default function GuestLayout({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-[var(--cp-bg)] text-[var(--cp-text)]">
            <Head title={title} />
            <header className="flex items-center justify-between border-b border-[var(--cp-border)] bg-[var(--cp-surface)] px-4 py-4 sm:px-6">
                <a href="/" className="flex items-center gap-2 text-lg font-semibold">
                    <span className="flex h-8 w-8 items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-sm font-bold text-white">
                        CP
                    </span>
                    ClassPilot
                </a>
                <ThemeToggle />
            </header>
            <main
                id="main-content"
                className="flex flex-1 items-start justify-center px-4 pt-8 pb-16"
            >
                <div className="w-full max-w-md">{children}</div>
            </main>
            <footer className="px-4 pb-6 text-center text-xs text-[var(--cp-text-muted)]">
                &copy; {new Date().getFullYear()} ClassPilot
            </footer>
        </div>
    );
}
