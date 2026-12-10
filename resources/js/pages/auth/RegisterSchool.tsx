import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import GuestLayout from '@/layouts/guest-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/app/form-field';

function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

const selectClass =
    'flex h-10 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border-strong)] bg-[var(--cp-surface)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';

export default function RegisterSchool({ timezones }: { timezones: string[] }) {
    const [slugTouched, setSlugTouched] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        school_name: '',
        school_slug: '',
        timezone: 'UTC',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/register-school');
    }

    return (
        <GuestLayout title="Register your school — ClassPilot">
            <Card>
                <CardHeader>
                    <CardTitle>Create your school workspace</CardTitle>
                    <CardDescription>
                        Set up your school and administrator account. You can invite teachers,
                        students, and parents afterwards.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-4">
                        <Field label="School name" htmlFor="school_name" error={errors.school_name}>
                            <Input
                                id="school_name"
                                value={data.school_name}
                                onChange={(e) => {
                                    setData('school_name', e.target.value);
                                    if (!slugTouched) {
                                        setData('school_slug', slugify(e.target.value));
                                    }
                                }}
                                autoComplete="organization"
                                required
                            />
                        </Field>
                        <Field
                            label="School subdomain slug"
                            htmlFor="school_slug"
                            error={errors.school_slug}
                            hint="Used in your school address, e.g. yourschool.classpilot.app"
                        >
                            <Input
                                id="school_slug"
                                value={data.school_slug}
                                onChange={(e) => {
                                    setSlugTouched(true);
                                    setData('school_slug', slugify(e.target.value));
                                }}
                                required
                            />
                        </Field>
                        <Field label="Timezone" htmlFor="timezone" error={errors.timezone}>
                            <select
                                id="timezone"
                                className={selectClass}
                                value={data.timezone}
                                onChange={(e) => setData('timezone', e.target.value)}
                                required
                            >
                                {timezones.map((tz) => (
                                    <option key={tz} value={tz}>
                                        {tz}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Administrator name" htmlFor="name" error={errors.name}>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                autoComplete="name"
                                required
                            />
                        </Field>
                        <Field label="Administrator email" htmlFor="email" error={errors.email}>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                autoComplete="email"
                                required
                            />
                        </Field>
                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                            hint="At least 8 characters."
                        >
                            <div className="relative">
                                <Input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    autoComplete="new-password"
                                    className="pr-16"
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
                        <Field
                            label="Confirm password"
                            htmlFor="password_confirmation"
                            error={errors.password_confirmation}
                        >
                            <Input
                                id="password_confirmation"
                                type={showPassword ? 'text' : 'password'}
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                autoComplete="new-password"
                                required
                            />
                        </Field>
                        <Button type="submit" className="w-full" disabled={processing}>
                            {processing ? 'Creating workspace…' : 'Create school workspace'}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
