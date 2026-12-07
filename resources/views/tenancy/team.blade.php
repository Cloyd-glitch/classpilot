<x-layouts.app title="Team & Invitations">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Team &amp; Invitations</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Invite staff, students, and guardians to {{ $school->name }}, and manage member access.
            </p>
        </div>

        @error('role')
            <div role="alert" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger)]">
                {{ $message }}
            </div>
        @enderror

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
            <h2 class="text-base font-semibold text-[var(--cp-text)]">Invite member</h2>
            <form method="POST" action="{{ route('invitations.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-6">
                    <label for="invite_email" class="block text-sm font-medium text-[var(--cp-text)]">Email address</label>
                    <input
                        id="invite_email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="teacher@school.edu"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)]"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-4">
                    <label for="invite_role" class="block text-sm font-medium text-[var(--cp-text)]">Role</label>
                    <select
                        id="invite_role"
                        name="role"
                        required
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)]"
                    >
                        @foreach ($invitableRoles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'teacher') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="w-full px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Send invite
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)] flex items-center justify-between">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Pending invitations ({{ $pendingInvitations->count() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Email</th>
                            <th class="px-4 py-2.5 font-medium">Role</th>
                            <th class="px-4 py-2.5 font-medium">Invited by</th>
                            <th class="px-4 py-2.5 font-medium">Expires</th>
                            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($pendingInvitations as $invitation)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-[var(--cp-text)]">{{ $invitation->email }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                                        {{ $invitation->role->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $invitation->invitedBy?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $invitation->expires_at->toFormattedDateString() }}</td>
                                <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                                    <form method="POST" action="{{ route('invitations.resend', $invitation) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                            Resend
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('invitations.destroy', $invitation) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                            Revoke
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No pending invitations.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">School members ({{ $members->count() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Name</th>
                            <th class="px-4 py-2.5 font-medium">Email</th>
                            <th class="px-4 py-2.5 font-medium">Role</th>
                            <th class="px-4 py-2.5 font-medium">Status</th>
                            <th class="px-4 py-2.5 font-medium text-right">Save</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @foreach ($members as $member)
                            @php($formId = 'member-form-'.$member->id)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-[var(--cp-text)]">
                                    <form id="{{ $formId }}" method="POST" action="{{ route('team.members.update', $member) }}">
                                        @csrf
                                        @method('PATCH')
                                    </form>
                                    {{ $member->name }}
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $member->email }}</td>
                                <td class="px-4 py-2.5">
                                    <select form="{{ $formId }}" name="role" aria-label="Role for {{ $member->name }}" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-sm text-[var(--cp-text)]">
                                        @foreach ($invitableRoles as $role)
                                            <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <select form="{{ $formId }}" name="is_active" aria-label="Status for {{ $member->name }}" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-sm text-[var(--cp-text)]">
                                        <option value="1" @selected($member->is_active)>Active</option>
                                        <option value="0" @selected(! $member->is_active)>Inactive</option>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <button form="{{ $formId }}" type="submit" class="px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                        Save
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
