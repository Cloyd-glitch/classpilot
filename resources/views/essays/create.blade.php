<x-layouts.app :title="'Essay Review — '.$schoolClass->subject->name">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $schoolClass->term->schoolYear->name }} &middot; {{ $schoolClass->term->name }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    AI Essay Review — {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
                </h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}
                    &middot; Teacher: {{ $schoolClass->teacher->name }}
                </p>
            </div>
            <a href="{{ route('classes.show', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                Back to Class
            </a>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
            <h2 class="text-base font-semibold text-[var(--cp-text)]">Paste an essay for feedback</h2>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                The AI returns rubric scores and comments to help you grade faster. It is a suggestion tool —
                always review the essay yourself before recording a grade. Reviews are not saved.
            </p>

            @error('review')
                <p class="mt-3 text-sm text-[var(--cp-danger)]">{{ $message }}</p>
            @enderror

            <form method="POST" action="{{ route('classes.essay-review.store', $schoolClass) }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="essay_text" class="block text-sm font-medium text-[var(--cp-text)]">Essay text</label>
                    <textarea id="essay_text" name="essay_text" rows="14" required minlength="50" maxlength="50000"
                        placeholder="Paste the student's essay here..."
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm font-mono">{{ old('essay_text') }}</textarea>
                    @error('essay_text')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="focus" class="block text-sm font-medium text-[var(--cp-text)]">Focus or instructions <span class="text-[var(--cp-text-muted)] font-normal">(optional)</span></label>
                    <input id="focus" name="focus" type="text" value="{{ old('focus') }}" maxlength="500"
                        placeholder="e.g. This was a timed persuasive essay; weigh argument strength over mechanics."
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                    @error('focus')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Get AI feedback
                </button>
                <span class="ml-2 text-xs text-[var(--cp-text-muted)]">This may take up to a minute for longer essays.</span>
            </form>
        </section>
    </div>
</x-layouts.app>
