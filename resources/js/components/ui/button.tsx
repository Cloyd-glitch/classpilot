import * as React from 'react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';

import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-[var(--cp-radius-sm)] text-sm font-medium transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default:
                    'bg-[var(--cp-primary)] text-white shadow-[var(--cp-shadow-control)] hover:bg-[var(--cp-primary-hover)]',
                secondary:
                    'border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)] shadow-[var(--cp-shadow-control)] hover:bg-[var(--cp-surface-muted)]',
                ghost: 'text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)] hover:text-[var(--cp-text)]',
                destructive:
                    'border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)]',
            },
            size: {
                default: 'h-9 px-4 py-2',
                sm: 'h-8 px-3 text-xs',
                lg: 'h-10 px-6',
                icon: 'h-9 w-9',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export interface ButtonProps
    extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
    ({ className, variant, size, asChild = false, ...props }, ref) => {
        const Comp = asChild ? Slot : 'button';

        return (
            <Comp
                className={cn(buttonVariants({ variant, size, className }))}
                ref={ref}
                {...props}
            />
        );
    },
);
Button.displayName = 'Button';

export { Button, buttonVariants };
