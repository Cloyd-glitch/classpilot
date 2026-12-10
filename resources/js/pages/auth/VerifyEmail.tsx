import { router, useForm, usePage } from '@inertiajs/react';
import GuestLayout from '@/layouts/guest-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import type { SharedData } from '@/types';

export default function VerifyEmail() {
    const { auth, flash } = usePage<SharedData>().props;
    const { post, processing } = useForm({});

    return (
        <GuestLayout title="Verify your email — ClassPilot">
            <Card>
                <CardHeader>
                    <CardTitle>Verify your email address</CardTitle>
                    <CardDescription>
                        We sent a verification link to{' '}
                        <span className="font-medium text-[var(--cp-text)]">
                            {auth.user?.email}
                        </span>
                        . Click the link in that email to activate your account.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {flash.status && (
                        <p
                            role="status"
                            className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-3 py-2 text-sm font-medium text-[var(--cp-text)]"
                        >
                            {flash.status}
                        </p>
                    )}
                    <p className="text-sm text-[var(--cp-text-muted)]">
                        Didn&apos;t get the email? Check your spam folder, or request a new link
                        below.
                    </p>
                    <div className="flex flex-col gap-2">
                        <Button
                            type="button"
                            disabled={processing}
                            onClick={() => post('/email/verification-notification')}
                        >
                            {processing ? 'Sending…' : 'Resend verification email'}
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => router.post('/logout')}
                        >
                            Sign out
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
