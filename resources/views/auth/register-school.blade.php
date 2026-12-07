<x-layouts.app title="Register School">
    <div class="max-w-lg mx-auto px-4 py-10">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Create your school workspace</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Set up your school tenant and primary administrator account.
            </p>

            <form method="POST" action="{{ route('register-school.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="school_name" class="block text-sm font-medium text-[var(--cp-text)]">School name</label>
                    <input
                        id="school_name"
                        name="school_name"
                        type="text"
                        value="{{ old('school_name') }}"
                        required
                        autofocus
                        placeholder="Lincoln Academy"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('school_name')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="school_slug" class="block text-sm font-medium text-[var(--cp-text)]">School subdomain slug</label>
                    <div class="mt-1 flex items-center rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] overflow-hidden">
                        <input
                            id="school_slug"
                            name="school_slug"
                            type="text"
                            value="{{ old('school_slug') }}"
                            required
                            placeholder="lincoln-academy"
                            class="block w-full bg-transparent px-3 py-2 text-base text-[var(--cp-text)] focus:outline-none"
                        >
                        <span class="px-3 py-2 text-xs font-medium text-[var(--cp-text-muted)] border-l border-[var(--cp-border)] bg-[var(--cp-surface-muted)] shrink-0">
                            .{{ config('app.domain') }}
                        </span>
                    </div>
                    @error('school_slug')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-medium text-[var(--cp-text)]">School timezone</label>
                    <select
                        id="timezone"
                        name="timezone"
                        required
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', 'UTC') === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <hr class="border-[var(--cp-border)]">

                <div>
                    <label for="name" class="block text-sm font-medium text-[var(--cp-text)]">Administrator name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-[var(--cp-text)]">Administrator email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('email')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                </div>

                <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Create school workspace
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
