import { useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import GuestLayout from '@/layouts/guest-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Field, FieldError } from '@/components/app/form-field';
import type { SharedData } from '@/types';

interface LoginProps extends SharedData {
    schoolName: string | null;
}

export default function Login({ schoolName }: LoginProps) {
    const { flash } = usePage<SharedData>().props;
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/login');
    }

    return (
        <GuestLayout title="Sign in — ClassPilot">
            <Card>
                <CardHeader>
                    <CardTitle>Sign in</CardTitle>
                    <CardDescription>
                        {schoolName
                            ? `Enter your ${schoolName} account credentials to continue.`
                            : 'Enter your school account credentials to continue.'}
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
                        <Field label="Password" htmlFor="password" error={errors.password}>
                            <div className="relative">
                                <Input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    className="pr-16"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((v) => !v)}
                                    className="absolute inset-y-0 right-0 flex items-center px-3 text-xs font-medium text-[var(--cp-text-muted)] hover:text-[var(--cp-text)]"
                                >
                                    {showPassword ? 'Hide' : 'Show'}
                                </button>
                            </div>
                        </Field>
                        <label className="flex items-center gap-2 text-sm text-[var(--cp-text-muted)]">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="h-4 w-4 rounded border-[var(--cp-border-strong)]"
                            />
                            Keep me signed in
                        </label>
                        <FieldError message={errors.remember} />
                        <Button type="submit" className="w-full" disabled={processing}>
                            {processing ? 'Signing in…' : 'Sign in'}
                        </Button>
                    </form>
                    <div className="mt-4 flex flex-col gap-2 text-center text-sm">
                        <Link
                            href="/forgot-password"
                            className="text-[var(--cp-primary-text)] hover:underline"
                        >
                            Forgot your password?
                        </Link>
                        <span className="text-[var(--cp-text-muted)]">
                            Setting up a new school?{' '}
                            <Link
                                href="/register-school"
                                className="font-medium text-[var(--cp-primary-text)] hover:underline"
                            >
                                Register your school
                            </Link>
                        </span>
                    </div>
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
