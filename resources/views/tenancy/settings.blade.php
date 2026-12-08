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

        <div class="mt-6 rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            <h2 class="text-lg font-semibold tracking-tight text-[var(--cp-text)]">Default Term-Grade Formula</h2>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                School-wide default calculation applied to classes unless a class overrides it.
            </p>

            <form method="POST" action="{{ route('settings.school.formula.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="formula_name" class="block text-sm font-medium text-[var(--cp-text)]">Formula label</label>
                    <input
                        id="formula_name"
                        name="name"
                        type="text"
                        value="{{ old('name', $formula->name) }}"
                        required
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-base text-[var(--cp-text)]"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="computation_mode" class="block text-sm font-medium text-[var(--cp-text)]">Computation Mode</label>
                        <select id="computation_mode" name="computation_mode" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            @foreach (\App\Enums\GradeComputationMode::cases() as $mode)
                                <option value="{{ $mode->value }}" @selected(old('computation_mode', $formula->computation_mode->value) === $mode->value)>{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="missing_score_policy" class="block text-sm font-medium text-[var(--cp-text)]">Missing Score Policy</label>
                        <select id="missing_score_policy" name="missing_score_policy" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                            @foreach (\App\Enums\MissingScorePolicy::cases() as $policy)
                                <option value="{{ $policy->value }}" @selected(old('missing_score_policy', $formula->missing_score_policy->value) === $policy->value)>{{ $policy->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="round_precision" class="block text-sm font-medium text-[var(--cp-text)]">Rounding Decimals</label>
                        <input id="round_precision" name="round_precision" type="number" min="0" max="4" value="{{ old('round_precision', $formula->round_precision) }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                    </div>
                </div>

                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                    Save Default Formula
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
