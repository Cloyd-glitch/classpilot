import * as React from 'react';

import { cn } from '@/lib/utils';

const Input = React.forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
    ({ className, type, ...props }, ref) => {
        return (
            <input
                type={type}
                className={cn(
                    'flex h-10 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-2 text-sm text-[var(--cp-text)] shadow-[var(--cp-shadow-control)] placeholder:text-[var(--cp-text-muted)] transition-colors focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1 disabled:cursor-not-allowed disabled:opacity-50',
                    className,
                )}
                ref={ref}
                {...props}
            />
        );
    },
);
Input.displayName = 'Input';

export { Input };
