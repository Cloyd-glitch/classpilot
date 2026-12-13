import { router, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import AppLayout from '@/layouts/app-layout';

interface SchoolRow {
    id: number;
    name: string;
    slug: string;
    timezone: string;
    usersCount: number;
    isActive: boolean;
}

interface AdminSchoolsProps extends PageProps {
    schools: SchoolRow[];
}

const smallButtonClass =
    'px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';

export default function AdminSchools({ schools }: AdminSchoolsProps) {
    const { flash } = usePage<AdminSchoolsProps>().props;

    const toggle = (school: SchoolRow) => {
        router.patch(
            `/admin/schools/${school.id}/toggle`,
            {},
            {
                preserveScroll: true,
                preserveState: false,
            },
        );
    };

    return (
        <AppLayout title="Platform Schools">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        Tenant Schools
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Platform-level directory of school tenants.
                    </p>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]"
                    >
                        {flash.status}
                    </div>
                )}

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">School</th>
                                    <th className="px-4 py-2.5 font-medium">Slug</th>
                                    <th className="px-4 py-2.5 font-medium">Timezone</th>
                                    <th className="px-4 py-2.5 font-medium">Users</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {schools.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No schools registered yet.
                                        </td>
                                    </tr>
                                ) : (
                                    schools.map((school) => (
                                        <tr key={school.id}>
                                            <td className="px-4 py-2.5 font-medium text-[var(--cp-text)]">
                                                {school.name}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {school.slug}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {school.timezone}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text)]">
                                                {school.usersCount}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span
                                                    className={`inline-flex items-center rounded-[var(--cp-radius-sm)] px-2 py-0.5 text-xs font-medium ${
                                                        school.isActive
                                                            ? 'bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]'
                                                            : 'bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]'
                                                    }`}
                                                >
                                                    {school.isActive ? 'Active' : 'Inactive'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => toggle(school)}
                                                    className={smallButtonClass}
                                                >
                                                    {school.isActive ? 'Deactivate' : 'Activate'}
                                                </button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
