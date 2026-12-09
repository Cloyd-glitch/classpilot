@extends('reports.pdf.layout', ['title' => 'Report card'])

@php
    $formatPercentage = static fn (?float $value): string => $value === null ? '—' : number_format($value, 2).'%';
@endphp

@section('content')
    @forelse ($cards as $card)
        <div @class(['page-break' => ! $loop->last])>
            <div class="header">
                <div class="kind">Report Card</div>
                <h1>{{ $school->name }}</h1>
                <div class="muted">{{ $term->schoolYear?->name }} &middot; {{ $term->name }}</div>
            </div>

            <table class="meta">
                <tr>
                    <td class="label">Student</td>
                    <td><strong>{{ $card['student']->fullName() }}</strong></td>
                    <td class="label">Student no.</td>
                    <td>{{ $card['student']->student_number }}</td>
                </tr>
                <tr>
                    <td class="label">Section</td>
                    <td>{{ $card['student']->section ? $card['student']->section->gradeLevel->name.' — '.$card['student']->section->name : 'Unassigned' }}</td>
                    <td class="label">Term dates</td>
                    <td>{{ $term->starts_on?->format('M j, Y') }} – {{ $term->ends_on?->format('M j, Y') }}</td>
                </tr>
            </table>

            <h2>Academic performance</h2>
            <table class="data">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th class="num">Term grade</th>
                        <th class="num">Letter</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($card['subjects'] as $subject)
                        <tr>
                            <td>
                                <strong>{{ $subject['code'] }}</strong> {{ $subject['name'] }}
                                @if ($subject['categories'] !== [])
                                    <div class="categories">
                                        @foreach ($subject['categories'] as $category)
                                            {{ $category['name'] }} ({{ rtrim(rtrim(number_format($category['weight'], 2), '0'), '.') }}%): {{ $formatPercentage($category['percentage']) }}@if (! $loop->last); @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>{{ $subject['teacher'] }}</td>
                            <td class="num">{{ $formatPercentage($subject['percentage']) }}</td>
                            <td class="num">{{ $subject['letter_grade'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="muted">No class enrollments for this term.</td>
                        </tr>
                    @endforelse
                    @if ($card['subjects'] !== [])
                        <tr class="total">
                            <td colspan="2">General average</td>
                            <td class="num">{{ $formatPercentage($card['general_average']) }}</td>
                            <td></td>
                        </tr>
                    @endif
                </tbody>
            </table>
            <p class="muted">Grades include published assessments only. A dash means no published scores yet.</p>

            <h2>Attendance this term</h2>
            <table class="data">
                <thead>
                    <tr>
                        <th class="num">Present</th>
                        <th class="num">Late</th>
                        <th class="num">Absent</th>
                        <th class="num">Excused</th>
                        <th class="num">Records</th>
                        <th class="num">Attendance rate</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="num">{{ $card['attendance']['present'] }}</td>
                        <td class="num">{{ $card['attendance']['late'] }}</td>
                        <td class="num">{{ $card['attendance']['absent'] }}</td>
                        <td class="num">{{ $card['attendance']['excused'] }}</td>
                        <td class="num">{{ $card['attendance']['total'] }}</td>
                        <td class="num">{{ $formatPercentage($card['attendance']['rate']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @empty
        <div class="header">
            <div class="kind">Report Card</div>
            <h1>{{ $school->name }}</h1>
            <div class="muted">{{ $term->schoolYear?->name }} &middot; {{ $term->name }}</div>
        </div>
        <p>No students were found for this report.</p>
    @endforelse
@endsection
