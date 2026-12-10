import { useForm, usePage } from '@inertiajs/react';
import GuestLayout from '@/layouts/guest-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';
import type { SharedData } from '@/types';

export default function ForgotPassword() {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/forgot-password');
    }

    return (
        <GuestLayout title="Reset password — ClassPilot">
            <Card>
                <CardHeader>
                    <CardTitle>Reset your password</CardTitle>
                    <CardDescription>
                        Enter your account email and we&apos;ll send you a reset link.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {flash.status && (
                        <p
                            role="status"
                            className="mb-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-3 py-2 text-sm font-medium text-[var(--cp-text)]"
                        >
                            {flash.status}
                        </p>
                    )}
                    <form onSubmit={submit} className="space-y-4">
                        <Field label="Email address" htmlFor="email" error={errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="email"
                                autoFocus
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                required
                            />
                        </Field>
                        <Button type="submit" className="w-full" disabled={processing}>
                            {processing ? 'Sending…' : 'Send reset link'}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
