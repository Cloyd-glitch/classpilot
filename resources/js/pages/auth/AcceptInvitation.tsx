import { Link, useForm, usePage } from '@inertiajs/react';
import GuestLayout from '@/layouts/guest-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Field, FieldError } from '@/components/app/form-field';
import type { SharedData } from '@/types';

interface InvitationSummary {
    email: string;
    roleLabel: string;
    schoolName: string | null;
}

interface AcceptInvitationProps extends SharedData {
    token: string;
    invitation: InvitationSummary | null;
    isValid: boolean;
}

export default function AcceptInvitation({ token, invitation, isValid }: AcceptInvitationProps) {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors } = useForm({
        token,
        name: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post(`/invitations/${token}`);
    }

    return (
        <GuestLayout title="Accept invitation — ClassPilot">
            <Card>
                <CardHeader>
                    <CardTitle>
                        {isValid ? 'You\u2019re invited to join' : 'Invitation unavailable'}
                    </CardTitle>
                    <CardDescription>
                        {isValid && invitation
                            ? `You've been invited to join ${invitation.schoolName ?? 'a school'} as ${invitation.roleLabel.toLowerCase()}. Set your name and password to get started.`
                            : 'This invitation link is invalid, expired, or has already been used. Ask your school administrator to send a new invitation.'}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {isValid && invitation && (
                        <>
                            {flash.status && (
                                <p
                                    role="status"
                                    className="mb-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-3 py-2 text-sm font-medium text-[var(--cp-text)]"
                                >
                                    {flash.status}
                                </p>
                            )}
                            <form onSubmit={submit} className="space-y-4">
                                <div className="rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)] px-3 py-2 text-sm text-[var(--cp-text-muted)]">
                                    Invited email:{' '}
                                    <span className="font-medium text-[var(--cp-text)]">
                                        {invitation.email}
                                    </span>
                                </div>
                                <Field label="Your full name" htmlFor="name" error={errors.name}>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        autoComplete="name"
                                        autoFocus
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Password"
                                    htmlFor="password"
                                    error={errors.password}
                                    hint="At least 8 characters."
                                >
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        autoComplete="new-password"
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Confirm password"
                                    htmlFor="password_confirmation"
                                    error={errors.password_confirmation}
                                >
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) =>
                                            setData('password_confirmation', e.target.value)
                                        }
                                        autoComplete="new-password"
                                        required
                                    />
                                </Field>
                                <FieldError message={errors.token} />
                                <Button type="submit" className="w-full" disabled={processing}>
                                    {processing ? 'Joining…' : 'Accept invitation & join'}
                                </Button>
                            </form>
                        </>
                    )}
                    {!isValid && (
                        <Button asChild variant="secondary" className="w-full">
                            <Link href="/login">Back to sign in</Link>
                        </Button>
                    )}
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
