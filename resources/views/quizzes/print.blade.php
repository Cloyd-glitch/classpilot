<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $quiz->title }} — {{ config('app.name') }}</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; color: #111; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        h1 { font-size: 1.4rem; margin-bottom: .25rem; }
        .meta { color: #555; font-size: .85rem; margin-bottom: 1.5rem; }
        .student-line { border-bottom: 1px solid #999; margin: 1.5rem 0; }
        ol.questions { padding-left: 1.5rem; }
        ol.questions li { margin-bottom: 1.25rem; }
        .options { list-style: none; padding-left: 1.25rem; margin: .35rem 0 0; }
        .options li { margin-bottom: .15rem; }
        .blank { display: inline-block; min-width: 16rem; border-bottom: 1px solid #999; height: 1.2em; vertical-align: bottom; }
        .answers { page-break-before: always; }
        .answers h2 { font-size: 1.1rem; }
        .answers li { margin-bottom: .5rem; font-size: .9rem; }
        .no-print { margin-bottom: 1rem; }
        .no-print button { padding: .5rem 1rem; font-size: .9rem; cursor: pointer; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('quizzes.show', $quiz) }}" style="margin-left: .75rem;">Back to quiz</a>
    </div>

    <h1>{{ $quiz->title }}</h1>
    <p class="meta">
        {{ $quiz->schoolClass->subject->name }} — {{ $quiz->schoolClass->section->name }}
        &middot; {{ $quiz->schoolClass->teacher->name ?? '' }}
        @if ($quiz->topic) &middot; {{ $quiz->topic }} @endif
    </p>
    <div class="student-line">Name: ______________________________ &nbsp;&nbsp; Date: ____________ &nbsp;&nbsp; Score: ______ / {{ $quiz->questions->sum('points') }}</div>

    <ol class="questions">
        @foreach ($quiz->questions as $question)
            <li>
                <div>{{ $loop->iteration }}. {{ $question->prompt }} <small>({{ $question->points }} pt{{ $question->points === 1 ? '' : 's' }})</small></div>
                @if ($question->type === \App\Enums\QuizQuestionType::MultipleChoice && is_array($question->options))
                    <ul class="options">
                        @foreach ($question->options as $index => $option)
                            <li>{{ chr(65 + $index) }}. {{ $option }}</li>
                        @endforeach
                    </ul>
                @elseif ($question->type === \App\Enums\QuizQuestionType::TrueFalse)
                    <div style="margin-top:.35rem;">&#9744; True &nbsp;&nbsp; &#9744; False</div>
                @else
                    <div style="margin-top:.35rem;"><span class="blank"></span></div>
                @endif
            </li>
        @endforeach
    </ol>

    <div class="answers">
        <h2>Answer key</h2>
        <ol>
            @foreach ($quiz->questions as $question)
                <li>
                    <strong>{{ $loop->iteration }}.</strong> {{ $question->correct_answer ?? '—' }}
                    @if ($question->explanation)
                        <br><small>{{ $question->explanation }}</small>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</body>
</html>
