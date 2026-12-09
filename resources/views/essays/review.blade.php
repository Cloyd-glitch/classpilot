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
            <div class="flex items-center gap-2">
                <a href="{{ route('classes.essay-review.create', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Review another essay
                </a>
                <a href="{{ route('classes.show', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Back to Class
                </a>
            </div>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Overall assessment</h2>
                <span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-[var(--cp-radius-sm)] border border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                    {{ number_format($review['overall_score'], 1) }} / 5.0
                </span>
            </div>
            <p class="mt-3 text-sm text-[var(--cp-text)]">{{ $review['summary'] }}</p>
            @if ($focus)
                <p class="mt-2 text-xs text-[var(--cp-text-muted)]">Teacher focus applied: {{ $focus }}</p>
            @endif
        </section>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Rubric</h2>
            </div>
            <div class="divide-y divide-[var(--cp-border)]">
                @foreach ($review['dimensions'] as $dimension)
                    <div class="px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-medium text-[var(--cp-text)]">{{ $dimension['label'] }}</h3>
                            <span class="text-sm font-semibold text-[var(--cp-text-muted)]">{{ number_format($dimension['score'], 1) }} / 5</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-[var(--cp-surface-muted)] overflow-hidden">
                            <div class="h-full rounded-full bg-[var(--cp-primary)]" style="width: {{ ($dimension['score'] / 5) * 100 }}%"></div>
                        </div>
                        <p class="mt-2 text-sm text-[var(--cp-text-muted)]">{{ $dimension['comment'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-success-soft)] p-5">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Strengths</h2>
                <ul class="mt-3 list-disc list-inside space-y-1.5 text-sm text-[var(--cp-text)]">
                    @forelse ($review['strengths'] as $strength)
                        <li>{{ $strength }}</li>
                    @empty
                        <li class="list-none text-[var(--cp-text-muted)]">None identified.</li>
                    @endforelse
                </ul>
            </section>
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Suggested improvements</h2>
                <ul class="mt-3 list-disc list-inside space-y-1.5 text-sm text-[var(--cp-text)]">
                    @forelse ($review['improvements'] as $improvement)
                        <li>{{ $improvement }}</li>
                    @empty
                        <li class="list-none text-[var(--cp-text-muted)]">None identified.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
            <h2 class="text-base font-semibold text-[var(--cp-text)]">Essay reviewed</h2>
            <pre class="mt-3 whitespace-pre-wrap text-sm text-[var(--cp-text-muted)] font-sans">{{ $essayText }}</pre>
        </section>
    </div>
</x-layouts.app>
