@extends('reports.pdf.layout', ['title' => 'Attendance summary'])

@php
    $formatRate = static fn (?float $value): string => $value === null ? '—' : number_format($value, 2).'%';
@endphp

@section('content')
    <div class="header">
        <div class="kind">Attendance Summary</div>
        <h1>{{ $school->name }}</h1>
        <div class="muted">{{ $schoolClass->term->schoolYear?->name }} &middot; {{ $schoolClass->term->name }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Class</td>
            <td><strong>{{ $schoolClass->subject->code }}</strong> {{ $schoolClass->subject->name }}</td>
            <td class="label">Section</td>
            <td>{{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}</td>
        </tr>
        <tr>
            <td class="label">Teacher</td>
            <td>{{ $schoolClass->teacher?->name ?? '—' }}</td>
            <td class="label">Period</td>
            <td>
                @if ($dateFrom || $dateTo)
                    {{ $dateFrom?->format('M j, Y') ?? 'Start of class' }} – {{ $dateTo?->format('M j, Y') ?? 'Today' }}
                @else
                    All recorded sessions
                @endif
                ({{ $report['session_count'] }} {{ Str::plural('session', $report['session_count']) }})
            </td>
        </tr>
    </table>

    <h2>Per-student attendance</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Student no.</th>
                <th>Student</th>
                <th class="num">Present</th>
                <th class="num">Late</th>
                <th class="num">Absent</th>
                <th class="num">Excused</th>
                <th class="num">Rate</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row['student']->student_number }}</td>
                    <td>{{ $row['student']->last_name }}, {{ $row['student']->first_name }}</td>
                    <td class="num">{{ $row['summary']['present'] }}</td>
                    <td class="num">{{ $row['summary']['late'] }}</td>
                    <td class="num">{{ $row['summary']['absent'] }}</td>
                    <td class="num">{{ $row['summary']['excused'] }}</td>
                    <td class="num">{{ $formatRate($row['summary']['rate']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="muted">No students are enrolled in this class.</td>
                </tr>
            @endforelse
            @if ($report['rows'] !== [])
                <tr class="total">
                    <td colspan="2">Class total</td>
                    <td class="num">{{ $report['totals']['present'] }}</td>
                    <td class="num">{{ $report['totals']['late'] }}</td>
                    <td class="num">{{ $report['totals']['absent'] }}</td>
                    <td class="num">{{ $report['totals']['excused'] }}</td>
                    <td class="num">{{ $formatRate($report['totals']['rate']) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
    <p class="muted">Attendance rate counts present and late as attended; excused records are left out of the rate.</p>
@endsection
