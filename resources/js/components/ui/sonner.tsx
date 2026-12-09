import { Toaster as Sonner, type ToasterProps } from 'sonner';

const Toaster = ({ ...props }: ToasterProps) => {
    return (
        <Sonner
            className="toaster group"
            toastOptions={{
                classNames: {
                    toast: 'group toast group-[.toaster]:bg-[var(--cp-surface)] group-[.toaster]:text-[var(--cp-text)] group-[.toaster]:border-[var(--cp-border)]',
                    description: 'group-[.toast]:text-[var(--cp-text-muted)]',
                    actionButton: 'group-[.toast]:bg-[var(--cp-primary)] group-[.toast]:text-white',
                    cancelButton:
                        'group-[.toast]:bg-[var(--cp-surface-muted)] group-[.toast]:text-[var(--cp-text)]',
                },
            }}
            {...props}
        />
    );
};

export { Toaster };
