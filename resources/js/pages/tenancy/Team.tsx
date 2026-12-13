import { router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Field } from '@/components/app/form-field';

interface TeamMember {
    id: number;
    name: string;
    email: string;
    role: string;
    roleLabel: string;
    isActive: boolean;
}

interface PendingInvitation {
    id: number;
    email: string;
    roleLabel: string;
    invitedByName: string | null;
    expiresAt: string;
}

interface TenancyTeamProps extends PageProps {
    schoolName: string;
    members: TeamMember[];
    pendingInvitations: PendingInvitation[];
    invitableRoles: { value: string; label: string }[];
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const tableCardClass =
    'overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]';
const primaryButtonClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const smallButtonClass =
    'px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';
const dangerSmallButtonClass =
    'px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';
const saveButtonClass =
    'px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';
const selectCellClass =
    'rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-sm text-[var(--cp-text)]';
const theadClass =
    'border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)]';

interface MemberDraft {
    role: string;
    is_active: string;
}

export default function TenancyTeam({
    schoolName,
    members,
    pendingInvitations,
    invitableRoles,
}: TenancyTeamProps) {
    const { errors, flash } = usePage<TenancyTeamProps>().props;

    const inviteForm = useForm({
        email: '',
        role: 'teacher',
    });

    const [memberDrafts, setMemberDrafts] = useState<Record<number, MemberDraft>>(() =>
        Object.fromEntries(
            members.map((member) => [
                member.id,
                { role: member.role, is_active: member.isActive ? '1' : '0' },
            ]),
        ),
    );

    const submitInvite = () => {
        inviteForm.post('/invitations', {
            preserveScroll: true,
            onSuccess: () => inviteForm.reset('email'),
        });
    };

    const resendInvitation = (id: number) => {
        router.post(`/invitations/${id}/resend`, {}, { preserveScroll: true });
    };

    const revokeInvitation = (id: number) => {
        if (!window.confirm('Revoke this invitation?')) {
            return;
        }
        router.delete(`/invitations/${id}`, { preserveScroll: true });
    };

    const saveMember = (member: TeamMember) => {
        const draft = memberDrafts[member.id];
        if (!draft) {
            return;
        }
        router.patch(
            `/team/members/${member.id}`,
            { role: draft.role, is_active: draft.is_active === '1' },
            { preserveScroll: true },
        );
    };

    const updateDraft = (memberId: number, patch: Partial<MemberDraft>) => {
        setMemberDrafts((prev) => {
            const current = prev[memberId];
            if (!current) {
                return prev;
            }
            return {
                ...prev,
                [memberId]: {
                    role: patch.role ?? current.role,
                    is_active: patch.is_active ?? current.is_active,
                },
            };
        });
    };

    return (
        <AppLayout title="Team & Invitations">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                        Team &amp; Invitations
                    </h1>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        Invite staff, students, and guardians to {schoolName}, and manage member
                        access.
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
                {errors.role && (
                    <div
                        role="alert"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]"
                    >
                        {errors.role}
                    </div>
                )}

                <section className={cardClass}>
                    <h2 className="text-base font-semibold text-[var(--cp-text)]">Invite member</h2>
                    <form
                        className="mt-4 grid grid-cols-1 items-end gap-3 sm:grid-cols-12"
                        onSubmit={(e) => {
                            e.preventDefault();
                            submitInvite();
                        }}
                    >
                        <div className="sm:col-span-6">
                            <Field
                                label="Email address"
                                htmlFor="invite_email"
                                error={errors.email}
                            >
                                <input
                                    id="invite_email"
                                    type="email"
                                    required
                                    value={inviteForm.data.email}
                                    onChange={(e) => inviteForm.setData('email', e.target.value)}
                                    placeholder="teacher@school.edu"
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                        <div className="sm:col-span-4">
                            <Field label="Role" htmlFor="invite_role">
                                <select
                                    id="invite_role"
                                    required
                                    value={inviteForm.data.role}
                                    onChange={(e) => inviteForm.setData('role', e.target.value)}
                                    className={inputClass}
                                >
                                    {invitableRoles.map((role) => (
                                        <option key={role.value} value={role.value}>
                                            {role.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                        <div className="sm:col-span-2">
                            <button
                                type="submit"
                                className={`${primaryButtonClass} w-full`}
                                disabled={inviteForm.processing}
                            >
                                Send invite
                            </button>
                        </div>
                    </form>
                </section>

                <section className={tableCardClass}>
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Pending invitations ({pendingInvitations.length})
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className={theadClass}>
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Email</th>
                                    <th className="px-4 py-2.5 font-medium">Role</th>
                                    <th className="px-4 py-2.5 font-medium">Invited by</th>
                                    <th className="px-4 py-2.5 font-medium">Expires</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {pendingInvitations.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]"
                                        >
                                            No pending invitations.
                                        </td>
                                    </tr>
                                ) : (
                                    pendingInvitations.map((invitation) => (
                                        <tr key={invitation.id}>
                                            <td className="px-4 py-2.5 font-medium text-[var(--cp-text)]">
                                                {invitation.email}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span className="inline-flex items-center rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2 py-0.5 text-xs font-medium text-[var(--cp-primary-text)]">
                                                    {invitation.roleLabel}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {invitation.invitedByName ?? '—'}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {invitation.expiresAt}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => resendInvitation(invitation.id)}
                                                    className={`${smallButtonClass} mr-2`}
                                                >
                                                    Resend
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => revokeInvitation(invitation.id)}
                                                    className={dangerSmallButtonClass}
                                                >
                                                    Revoke
                                                </button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className={tableCardClass}>
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            School members ({members.length})
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className={theadClass}>
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Name</th>
                                    <th className="px-4 py-2.5 font-medium">Email</th>
                                    <th className="px-4 py-2.5 font-medium">Role</th>
                                    <th className="px-4 py-2.5 font-medium">Status</th>
                                    <th className="px-4 py-2.5 text-right font-medium">Save</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--cp-border)]">
                                {members.map((member) => {
                                    const draft = memberDrafts[member.id];
                                    return (
                                        <tr key={member.id}>
                                            <td className="px-4 py-2.5 font-medium text-[var(--cp-text)]">
                                                {member.name}
                                            </td>
                                            <td className="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                                {member.email}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <select
                                                    aria-label={`Role for ${member.name}`}
                                                    value={draft?.role ?? member.role}
                                                    onChange={(e) =>
                                                        updateDraft(member.id, {
                                                            role: e.target.value,
                                                        })
                                                    }
                                                    className={selectCellClass}
                                                >
                                                    {invitableRoles.map((role) => (
                                                        <option key={role.value} value={role.value}>
                                                            {role.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <select
                                                    aria-label={`Status for ${member.name}`}
                                                    value={
                                                        draft?.is_active ??
                                                        (member.isActive ? '1' : '0')
                                                    }
                                                    onChange={(e) =>
                                                        updateDraft(member.id, {
                                                            is_active: e.target.value,
                                                        })
                                                    }
                                                    className={selectCellClass}
                                                >
                                                    <option value="1">Active</option>
                                                    <option value="0">Inactive</option>
                                                </select>
                                            </td>
                                            <td className="px-4 py-2.5 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => saveMember(member)}
                                                    className={saveButtonClass}
                                                >
                                                    Save
                                                </button>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
