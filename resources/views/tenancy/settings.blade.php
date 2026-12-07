<x-layouts.app title="School Settings">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">School settings</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Update basic profile and timezone settings for {{ $school->name }}.
            </p>

            <form method="POST" action="{{ route('settings.school.update') }}" class="mt-6 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="block text-sm font-medium text-[var(--cp-text)]">School name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $school->name) }}"
                        required
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="slug_display" class="block text-sm font-medium text-[var(--cp-text)]">Subdomain</label>
                    <input
                        id="slug_display"
                        type="text"
                        value="{{ $school->slug }}.{{ config('app.domain') }}"
                        disabled
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-3 py-2 text-base text-[var(--cp-text-muted)]"
                    >
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-medium text-[var(--cp-text)]">Timezone</label>
                    <select
                        id="timezone"
                        name="timezone"
                        required
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $school->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <p class="mt-1 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Save settings
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
