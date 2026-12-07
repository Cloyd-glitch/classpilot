<x-layouts.app title="Accept Invitation">
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            @if (! $isValid)
                <h1 class="text-xl font-semibold text-[var(--cp-text)]">Invitation unavailable</h1>
                <p class="mt-2 text-sm text-[var(--cp-text-muted)]">
                    This invitation link is invalid, has already been accepted, or has expired. Ask your school administrator to send a new invitation.
                </p>
                <div class="mt-6">
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                        Go to sign in
                    </a>
                </div>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                    {{ $invitation->role->label() }}
                </span>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    Join {{ $invitation->school->name }}
                </h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Accepting invitation for <strong class="text-[var(--cp-text)]">{{ $invitation->email }}</strong>
                </p>

                @error('token')
                    <div class="mt-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-3 py-2 text-sm text-[var(--cp-danger)]">
                        {{ $message }}
                    </div>
                @enderror

                <form method="POST" action="{{ route('invitations.accept', ['token' => $token]) }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-medium text-[var(--cp-text)]">Full name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                        >
                        @error('name')
                            <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-[var(--cp-text)]">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                        >
                        @error('password')
                            <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-[var(--cp-text)]">Confirm password</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                        >
                    </div>

                    <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Accept invitation and join
                    </button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
