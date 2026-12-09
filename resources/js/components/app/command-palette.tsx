import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';
import {
    CommandDialog,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { navIcon } from './nav-icons';
import type { NavItem } from '@/types';

export function CommandPalette({ items }: { items: NavItem[] }) {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => document.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="hidden h-9 w-64 items-center gap-2 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] px-3 text-sm text-[var(--cp-text-muted)] transition-colors hover:bg-[var(--cp-surface-muted)] sm:flex"
                aria-label="Open command palette"
            >
                <svg
                    viewBox="0 0 24 24"
                    className="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    aria-hidden="true"
                >
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                Search or jump to…
                <kbd className="ml-auto rounded border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-1.5 py-0.5 text-[10px] font-medium">
                    Ctrl K
                </kbd>
            </button>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="flex h-9 w-9 items-center justify-center rounded-[var(--cp-radius-sm)] text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)] sm:hidden"
                aria-label="Open command palette"
            >
                <svg
                    viewBox="0 0 24 24"
                    className="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    aria-hidden="true"
                >
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
            </button>
            <CommandDialog open={open} onOpenChange={setOpen}>
                <CommandInput placeholder="Type a page name…" />
                <CommandList>
                    <CommandEmpty>No pages found.</CommandEmpty>
                    <CommandGroup heading="Navigate">
                        {items.map((item) => {
                            const Icon = navIcon(item.icon);

                            return (
                                <CommandItem
                                    key={item.href}
                                    value={item.label}
                                    onSelect={() => {
                                        setOpen(false);
                                        router.visit(item.href);
                                    }}
                                >
                                    <Icon aria-hidden="true" />
                                    {item.label}
                                </CommandItem>
                            );
                        })}
                    </CommandGroup>
                </CommandList>
            </CommandDialog>
        </>
    );
}
