import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

function Skeleton({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn(
                'animate-pulse rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)]',
                className,
            )}
            {...props}
        />
    );
}

export { Skeleton };
