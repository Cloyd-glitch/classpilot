<x-layouts.app title="Sign in">
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                Sign in{{ $school ? ' to '.$school->name : '' }}
            </h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Enter your school account credentials to continue.
            </p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-[var(--cp-text)]">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('email')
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
                        autocomplete="current-password"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('password')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-[var(--cp-border)]">
                    <label for="remember" class="text-sm text-[var(--cp-text-muted)]">Keep me signed in</label>
                </div>

                <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Sign in
                </button>
            </form>

            @if (! $school)
                <p class="mt-6 text-sm text-[var(--cp-text-muted)] text-center">
                    Setting up a new school?
                    <a href="{{ route('register-school.create') }}" class="font-medium text-[var(--cp-primary)] hover:underline">Register your school</a>
                </p>
            @endif
        </div>
    </div>
</x-layouts.app>
