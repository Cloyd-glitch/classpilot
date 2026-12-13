import type { PageProps } from '@inertiajs/core';
import { Link } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Access denied',
        description:
            "You don't have permission to view this page. If you think this is a mistake, contact your school administrator.",
    },
    404: {
        title: 'Page not found',
        description: "The page you're looking for doesn't exist or may have been moved.",
    },
    419: {
        title: 'Session expired',
        description: 'Your session expired. Please go back and try again.',
    },
    429: {
        title: 'Too many requests',
        description: 'You are doing that too often. Please wait a moment and try again.',
    },
    500: {
        title: 'Something went wrong',
        description: 'An unexpected error occurred. Our team has been notified — please try again.',
    },
    503: {
        title: 'Under maintenance',
        description:
            'ClassPilot is temporarily unavailable while we perform maintenance. Please check back soon.',
    },
};

export default function Error({ status }: PageProps & { status: number }) {
    const { title, description } = messages[status] ?? {
        title: 'Something went wrong',
        description: 'An unexpected error occurred. Please try again.',
    };

    return (
        <AppLayout title={`${status} — ${title}`}>
            <div className="mx-auto flex max-w-xl flex-col items-center gap-6 px-4 py-24 text-center">
                <p className="text-6xl font-bold text-[var(--cp-primary-text)]">{status}</p>
                <div className="space-y-2">
                    <h1 className="text-2xl font-semibold text-[var(--cp-text)]">{title}</h1>
                    <p className="text-sm text-[var(--cp-text-muted)]">{description}</p>
                </div>
                <div className="flex items-center gap-3">
                    <Button asChild>
                        <Link href="/dashboard">Back to dashboard</Link>
                    </Button>
                    <Button asChild variant="secondary">
                        <a href="/">Go home</a>
                    </Button>
                </div>
            </div>
        </AppLayout>
    );
}
