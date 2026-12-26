import { Link, usePage } from '@inertiajs/react';
import { navIcon } from './nav-icons';
import { cn } from '@/lib/utils';
import type { NavItem, SharedData } from '@/types';

function navigationPath(url: string): string {
    return (
        url
            .replace(/^https?:\/\/[^/]+/, '')
            .split(/[?#]/)[0]
            ?.replace(/\/$/, '') || '/'
    );
}

function matchesPath(path: string, currentPath: string): boolean {
    if (path === '/') {
        return currentPath === '/';
    }

    return currentPath === path || currentPath.startsWith(`${path}/`);
}

export function SidebarNav({ items, onNavigate }: { items: NavItem[]; onNavigate?: () => void }) {
    const { url } = usePage();
    const currentPath = navigationPath(url);
    const activePath = items
        .map((item) => navigationPath(item.href))
        .filter((path) => matchesPath(path, currentPath))
        .sort((first, second) => second.length - first.length)[0];

    return (
        <nav
            aria-label="Main navigation"
            className="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto px-3 py-4"
        >
            {items.map((item) => {
                const Icon = navIcon(item.icon);
                const active = navigationPath(item.href) === activePath;

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        {...(onNavigate ? { onClick: onNavigate } : {})}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex min-h-11 items-center gap-3 rounded-[var(--cp-radius-md)] px-3 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]'
                                : 'text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)] hover:text-[var(--cp-text)]',
                        )}
                    >
                        <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}

export function SidebarBrand({
    schoolName,
    className,
}: {
    schoolName: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex h-16 shrink-0 items-center gap-3 border-b border-[var(--cp-border)] px-5',
                className,
            )}
        >
            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white">
                <svg
                    viewBox="0 0 24 24"
                    className="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    aria-hidden="true"
                >
                    <path d="M12 3 2 8l10 5 10-5-10-5Z" />
                    <path d="M6 10.5V16c0 1.7 2.7 3 6 3s6-1.3 6-3v-5.5" />
                </svg>
            </span>
            <span className="truncate text-sm font-semibold text-[var(--cp-text)]">
                {schoolName}
            </span>
        </div>
    );
}

export function useSharedProps() {
    return usePage<SharedData>().props;
}
