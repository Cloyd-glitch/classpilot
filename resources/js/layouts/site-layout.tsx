import { Link, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { ThemeToggle } from '@/components/app/theme-toggle';

interface SiteLayoutProps {
    title: string;
    description?: string;
    children: ReactNode;
}

const navLinkClass =
    'text-sm font-medium text-[var(--cp-text-muted)] hover:text-[var(--cp-text)] transition-colors';
const footerLinkClass =
    'text-sm text-[var(--cp-text-muted)] hover:text-[var(--cp-text)] transition-colors';
const primaryButtonClass =
    'inline-flex items-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] px-4 py-2 text-sm font-medium text-white hover:bg-[var(--cp-primary-hover)] transition-colors';
const outlineButtonClass =
    'inline-flex items-center rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] px-4 py-2 text-sm font-medium text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)] transition-colors';

const productLinks = [
    { href: '/features', label: 'Features' },
    { href: '/pricing', label: 'Pricing' },
    { href: '/#ai', label: 'AI tools' },
];
const resourceLinks = [
    { href: '/faq', label: 'FAQ' },
    { href: '/contact', label: 'Contact' },
];
const legalLinks = [
    { href: '/terms', label: 'Terms of Service' },
    { href: '/privacy', label: 'Privacy Policy' },
];

export default function SiteLayout({ title, description, children }: SiteLayoutProps) {
    const { auth, school } = usePage<PageProps>().props;
    const isAuthed = auth.user !== null;
    const appUrl = typeof window !== 'undefined' ? window.location.origin : '';

    return (
        <div className="flex min-h-screen flex-col bg-[var(--cp-bg)] text-[var(--cp-text)]">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-[var(--cp-radius-sm)] focus:bg-[var(--cp-primary)] focus:px-4 focus:py-2 focus:text-white"
            >
                Skip to content
            </a>
            <Head title={title}>
                {description && <meta name="description" content={description} />}
                <meta property="og:title" content={title} />
                {description && <meta property="og:description" content={description} />}
                <meta property="og:type" content="website" />
                <meta property="og:url" content={appUrl} />
                <meta name="twitter:card" content="summary" />
            </Head>

            <header className="sticky top-0 z-40 border-b border-[var(--cp-border)] bg-[var(--cp-bg)]/90 backdrop-blur">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <Link href="/" className="flex items-center gap-2 text-lg font-semibold">
                        <span className="flex h-8 w-8 items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-sm font-bold text-white">
                            CP
                        </span>
                        ClassPilot
                    </Link>

                    <nav className="hidden items-center gap-6 md:flex" aria-label="Primary">
                        {productLinks.map((link) => (
                            <Link key={link.href} href={link.href} className={navLinkClass}>
                                {link.label}
                            </Link>
                        ))}
                        {resourceLinks.map((link) => (
                            <Link key={link.href} href={link.href} className={navLinkClass}>
                                {link.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <ThemeToggle />
                        {isAuthed ? (
                            <Link
                                href={school ? '/dashboard' : '/admin/schools'}
                                className={primaryButtonClass}
                            >
                                Go to workspace
                            </Link>
                        ) : (
                            <>
                                <Link href="/login" className={outlineButtonClass}>
                                    Sign in
                                </Link>
                                {!school && (
                                    <Link href="/register-school" className={primaryButtonClass}>
                                        Register your school
                                    </Link>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </header>

            <main id="main-content" className="flex-1">
                {children}
            </main>

            <footer className="border-t border-[var(--cp-border)] bg-[var(--cp-surface)]">
                <div className="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 md:grid-cols-4">
                    <div>
                        <p className="flex items-center gap-2 text-base font-semibold">
                            <span className="flex h-7 w-7 items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-xs font-bold text-white">
                                CP
                            </span>
                            ClassPilot
                        </p>
                        <p className="mt-3 text-sm text-[var(--cp-text-muted)]">
                            School administration, attendance, gradebooks, and parent portals for
                            small schools.
                        </p>
                    </div>
                    <nav aria-label="Product">
                        <p className="text-sm font-semibold">Product</p>
                        <ul className="mt-3 space-y-2">
                            {productLinks.map((link) => (
                                <li key={link.href}>
                                    <Link href={link.href} className={footerLinkClass}>
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                    <nav aria-label="Resources">
                        <p className="text-sm font-semibold">Resources</p>
                        <ul className="mt-3 space-y-2">
                            {resourceLinks.map((link) => (
                                <li key={link.href}>
                                    <Link href={link.href} className={footerLinkClass}>
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                    <nav aria-label="Legal">
                        <p className="text-sm font-semibold">Legal</p>
                        <ul className="mt-3 space-y-2">
                            {legalLinks.map((link) => (
                                <li key={link.href}>
                                    <Link href={link.href} className={footerLinkClass}>
                                        {link.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                </div>
                <div className="border-t border-[var(--cp-border)]">
                    <p className="mx-auto max-w-6xl px-4 py-4 text-xs text-[var(--cp-text-muted)] sm:px-6">
                        &copy; {new Date().getFullYear()} ClassPilot. All rights reserved.
                    </p>
                </div>
            </footer>
        </div>
    );
}
