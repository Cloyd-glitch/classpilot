<x-layouts.app :title="$quiz->title">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $quiz->schoolClass->term->schoolYear->name ?? '' }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">{{ $quiz->title }}</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ $quiz->schoolClass->subject->name }} · {{ $quiz->schoolClass->section->name }}
                    @if ($quiz->topic) &middot; {{ $quiz->topic }} @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if ($quiz->isReady())
                    <a href="{{ route('quizzes.print', $quiz) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">Print quiz</a>
                @endif
                <a href="{{ route('classes.quizzes.index', $quiz->schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">Back</a>
            </div>
        </div>

        @if ($quiz->status->isInProgress())
            <div class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] px-4 py-3 text-sm text-[var(--cp-text-muted)]">
                This quiz is still being generated. Refresh in a moment.
            </div>
        @elseif ($quiz->status === \App\Enums\QuizStatus::Failed)
            <div class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-text)]">
                {{ $quiz->error_message ?? 'Quiz generation failed.' }}
            </div>
        @else
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Questions &amp; answer key</h2>
                <ol class="mt-4 space-y-5">
                    @foreach ($quiz->questions as $question)
                        <li class="border-b border-[var(--cp-border)] pb-4 last:border-0">
                            <div class="flex items-start gap-3">
                                <span class="shrink-0 text-sm font-semibold text-[var(--cp-text-muted)]">{{ $loop->iteration }}.</span>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-[var(--cp-text)]">{{ $question->prompt }}</p>
                                    @if ($question->type === \App\Enums\QuizQuestionType::MultipleChoice && is_array($question->options))
                                        <ul class="mt-2 space-y-1">
                                            @foreach ($question->options as $index => $option)
                                                @php $letter = chr(65 + $index); @endphp
                                                <li class="text-sm {{ $question->correct_answer === $letter ? 'font-semibold text-[var(--cp-success)]' : 'text-[var(--cp-text-muted)]' }}">
                                                    {{ $letter }}. {{ $option }}
                                                    @if ($question->correct_answer === $letter) <span class="text-xs">✓</span> @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @elseif ($question->type === \App\Enums\QuizQuestionType::TrueFalse)
                                        <p class="mt-1 text-sm text-[var(--cp-text-muted)]">True &nbsp;/&nbsp; False</p>
                                    @endif
                                    <p class="mt-2 text-xs text-[var(--cp-text-muted)]">
                                        Answer: <span class="font-medium text-[var(--cp-text)]">{{ $question->correct_answer ?? '—' }}</span>
                                        @if ($question->explanation)
                                            &middot; {{ $question->explanation }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</x-layouts.app>
