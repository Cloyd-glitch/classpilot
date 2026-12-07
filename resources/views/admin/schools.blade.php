<x-layouts.app title="Platform Schools">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Tenant Schools</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Platform-level directory of school tenants.
            </p>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">School</th>
                            <th class="px-4 py-2.5 font-medium">Slug</th>
                            <th class="px-4 py-2.5 font-medium">Timezone</th>
                            <th class="px-4 py-2.5 font-medium">Users</th>
                            <th class="px-4 py-2.5 font-medium">Status</th>
                            <th class="px-4 py-2.5 font-medium text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($schools as $school)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-[var(--cp-text)]">{{ $school->name }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $school->slug }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $school->timezone }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text)]">{{ $school->users_count }}</td>
                                <td class="px-4 py-2.5">
                                    @if ($school->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]">
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger)]">
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('admin.schools.toggle', $school) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                            {{ $school->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No schools registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
