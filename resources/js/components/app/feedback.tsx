import type { ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';

export function EmptyState({
    title,
    description,
    actionLabel,
    actionHref,
    onAction,
    className,
}: {
    title: string;
    description?: string | undefined;
    actionLabel?: string | undefined;
    actionHref?: string | undefined;
    onAction?: (() => void) | undefined;
    className?: string | undefined;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center gap-3 rounded-[var(--cp-radius-md)] border border-dashed border-[var(--cp-border)] bg-[var(--cp-surface)] px-6 py-12 text-center',
                className,
            )}
        >
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)]">
                <Inbox className="h-6 w-6" aria-hidden="true" />
            </span>
            <div className="space-y-1">
                <h3 className="text-sm font-semibold text-[var(--cp-text)]">{title}</h3>
                {description ? (
                    <p className="max-w-sm text-sm text-[var(--cp-text-muted)]">{description}</p>
                ) : null}
            </div>
            {actionLabel && actionHref ? (
                <Button asChild size="sm">
                    <Link href={actionHref}>{actionLabel}</Link>
                </Button>
            ) : null}
            {actionLabel && onAction ? (
                <Button size="sm" onClick={onAction}>
                    {actionLabel}
                </Button>
            ) : null}
        </div>
    );
}

export function StatCard({
    label,
    value,
    hint,
    icon,
}: {
    label: string;
    value: ReactNode;
    hint?: string | undefined;
    icon?: ReactNode;
}) {
    return (
        <Card className="p-5">
            <div className="flex items-center justify-between gap-2">
                <div className="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {label}
                </div>
                {icon ? (
                    <span className="rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] p-2 text-[var(--cp-primary-text)]">
                        {icon}
                    </span>
                ) : null}
            </div>
            <div className="mt-2 text-2xl font-semibold text-[var(--cp-text)]">{value}</div>
            {hint ? <p className="mt-1 text-xs text-[var(--cp-text-muted)]">{hint}</p> : null}
        </Card>
    );
}
