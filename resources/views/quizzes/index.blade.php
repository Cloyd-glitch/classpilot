<x-layouts.app :title="'Quizzes — '.$schoolClass->subject->name">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $schoolClass->term->schoolYear->name }} &middot; {{ $schoolClass->term->name }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    AI Quiz Generator — {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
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
            <h2 class="text-base font-semibold text-[var(--cp-text)]">Generate a quiz</h2>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Describe a topic and pick the question types. Generation runs in the background — you can leave this page.
            </p>

            <form method="POST" action="{{ route('classes.quizzes.store', $schoolClass) }}" class="mt-4 space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="title" class="block text-sm font-medium text-[var(--cp-text)]">Quiz title</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="120" placeholder="e.g. Fractions Quiz — Week 3"
                            class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                        @error('title')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="question_count" class="block text-sm font-medium text-[var(--cp-text)]">Number of questions</label>
                        <input id="question_count" name="question_count" type="number" min="1" max="50" value="{{ old('question_count', 10) }}" required
                            class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">
                        @error('question_count')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="topic" class="block text-sm font-medium text-[var(--cp-text)]">Topic or instructions <span class="text-[var(--cp-text-muted)] font-normal">(optional)</span></label>
                    <textarea id="topic" name="topic" rows="2" maxlength="1000" placeholder="e.g. Focus on adding unlike denominators; avoid decimals."
                        class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm">{{ old('topic') }}</textarea>
                    @error('topic')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                </div>

                <fieldset>
                    <legend class="block text-sm font-medium text-[var(--cp-text)]">Question types</legend>
                    <div class="mt-2 flex flex-wrap gap-4">
                        @foreach ($questionTypes as $type)
                            <label class="inline-flex items-center gap-2 text-sm text-[var(--cp-text)]">
                                <input type="checkbox" name="types[]" value="{{ $type->value }}"
                                    @checked(in_array($type->value, old('types', \App\Enums\QuizQuestionType::values()), true))
                                    class="rounded border-[var(--cp-border)]">
                                {{ $type->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('types')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                    @error('types.*')<p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>@enderror
                </fieldset>

                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Generate quiz
                </button>
            </form>
        </section>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Generated quizzes ({{ $quizzes->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Title</th>
                            <th class="px-4 py-2.5 font-medium">Created by</th>
                            <th class="px-4 py-2.5 font-medium">Status</th>
                            <th class="px-4 py-2.5 font-medium">Questions</th>
                            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($quizzes as $quiz)
                            <tr>
                                <td class="px-4 py-2.5 font-medium">
                                    <a href="{{ route('quizzes.show', $quiz) }}" class="text-[var(--cp-primary)] hover:underline">{{ $quiz->title }}</a>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $quiz->createdBy->name ?? '—' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border {{ $quiz->status === \App\Enums\QuizStatus::Completed ? 'border-[var(--cp-success)] bg-[var(--cp-success-soft)]' : ($quiz->status === \App\Enums\QuizStatus::Failed ? 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)]' : 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)]') }}">
                                        {{ $quiz->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $quiz->question_count }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if ($quiz->isReady())
                                        <a href="{{ route('quizzes.print', $quiz) }}" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">Print</a>
                                    @endif
                                    <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" class="inline" onsubmit="return confirm('Delete this quiz?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No quizzes generated for this class yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
