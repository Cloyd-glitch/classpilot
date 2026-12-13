import type { ReactNode } from 'react';
import { Label } from '@/components/ui/label';

export function FieldError({ message }: { message?: string | undefined }) {
    if (!message) {
        return null;
    }

    return <p className="text-sm text-[var(--cp-danger-text)]">{message}</p>;
}

export function Field({
    label,
    htmlFor,
    error,
    children,
    hint,
}: {
    label: string;
    htmlFor: string;
    error?: string | undefined;
    hint?: string | undefined;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && !error ? <p className="text-xs text-[var(--cp-text-muted)]">{hint}</p> : null}
            <FieldError message={error} />
        </div>
    );
}
