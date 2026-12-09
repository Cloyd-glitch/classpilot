@php
    $portalHeading = $user->isParent() ? 'Family Portal' : 'My Student Portal';
@endphp

<x-layouts.app :title="$portalHeading">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">{{ $portalHeading }}</h1>
                    <span class="inline-flex px-2.5 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                        Read-Only
                    </span>
                </div>
                @if ($selectedStudent !== null)
                    <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                        {{ $selectedStudent->fullName() }}
                        &middot; ID <span class="font-mono">{{ $selectedStudent->student_number }}</span>
                        &middot; {{ $selectedStudent->section ? $selectedStudent->section->gradeLevel->name.' — '.$selectedStudent->section->name : 'No section assigned' }}
                        &middot; Status: {{ $selectedStudent->status->label() }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('calendar.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    School Calendar
                </a>
                <a href="{{ route('announcements.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Announcements
                </a>
            </div>
        </div>

        @if ($user->isParent() && $students->count() > 1)
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">Linked Children</div>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($students as $child)
                        @php($isActive = $selectedStudent !== null && $child->id === $selectedStudent->id)
                        <a
                            href="{{ route('portal.index', ['student_id' => $child->id]) }}"
                            class="px-3.5 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border {{ $isActive ? 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]' : 'border-[var(--cp-border)] bg-[var(--cp-bg)] text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]' }}"
                        >
                            {{ $child->fullName() }}
                            <span class="ml-1 font-mono text-xs opacity-75">({{ $child->student_number }})</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($portalData === null)
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8 text-center space-y-2">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">No student profile linked yet</h2>
                <p class="text-sm text-[var(--cp-text-muted)]">
                    Your account is active, but a student record has not been linked yet. Please contact your school office.
                </p>
            </div>
        @else
            <x-attendance-summary-cards :summary="$portalData['attendanceSummary']" />

            <section class="space-y-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--cp-text)]">Enrolled Classes &amp; Grades</h2>
                    <p class="text-xs text-[var(--cp-text-muted)]">Term averages include published assessments only.</p>
                </div>

                @forelse ($portalData['classCards'] as $card)
                    @php($class = $card['schoolClass'])
                    @php($grade = $card['gradeSummary'])
                    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                        <div class="px-5 py-4 border-b border-[var(--cp-border)] flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h3 class="text-base font-semibold text-[var(--cp-text)]">
                                    {{ $class->subject->code }} · {{ $class->subject->name }}
                                </h3>
                                <p class="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                                    {{ $class->term->name }}
                                    &middot; Teacher: {{ $class->teacher->name }}
                                    @if ($class->room)
                                        &middot; Room {{ $class->room }}
                                    @endif
                                    &middot; {{ $card['status_label'] }}
                                </p>
                            </div>

                            <div class="text-right">
                                <div class="text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">Current Term Grade</div>
                                <div class="text-lg font-semibold text-[var(--cp-text)]">
                                    @if ($grade['percentage'] !== null)
                                        {{ number_format($grade['percentage'], 2) }}%
                                        <span class="ml-1 inline-flex px-2 py-0.5 text-xs font-semibold rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]">
                                            {{ $grade['letter_grade'] }}
                                        </span>
                                    @else
                                        <span class="text-sm font-normal text-[var(--cp-text-muted)]">No graded work yet</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($grade['categories'] !== [])
                            <div class="px-5 py-2.5 bg-[var(--cp-surface-muted)] border-b border-[var(--cp-border)] flex flex-wrap gap-2">
                                @foreach ($grade['categories'] as $categorySummary)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] text-[var(--cp-text)]">
                                        <span class="font-medium">{{ $categorySummary['name'] }}</span>
                                        <span class="text-[var(--cp-text-muted)]">({{ number_format($categorySummary['weight'], 0) }}%):</span>
                                        <span class="font-semibold">
                                            {{ $categorySummary['percentage'] !== null ? number_format($categorySummary['percentage'], 1).'%' : '—' }}
                                        </span>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-[var(--cp-surface-muted)]/60 text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                                    <tr>
                                        <th class="px-4 py-2 font-medium">Assessment</th>
                                        <th class="px-4 py-2 font-medium">Category</th>
                                        <th class="px-4 py-2 font-medium">Due Date</th>
                                        <th class="px-4 py-2 font-medium text-right">Score</th>
                                        <th class="px-4 py-2 font-medium">Remarks</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[var(--cp-border)]">
                                    @forelse ($card['assessments'] as $row)
                                        @php($assessment = $row['assessment'])
                                        @php($score = $row['score'])
                                        <tr>
                                            <td class="px-4 py-2 font-medium text-[var(--cp-text)]">{{ $assessment->title }}</td>
                                            <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $assessment->category?->name ?? 'General' }}</td>
                                            <td class="px-4 py-2 text-xs text-[var(--cp-text-muted)]">{{ $assessment->due_date?->toFormattedDateString() ?? '—' }}</td>
                                            <td class="px-4 py-2 text-right font-mono text-xs">
                                                @if ($score !== null && $score->is_excused)
                                                    <span class="inline-flex px-2 py-0.5 rounded bg-[var(--cp-primary-soft)] text-[var(--cp-primary)] font-sans font-medium">Excused</span>
                                                @elseif ($score !== null && $score->points_earned !== null)
                                                    <span class="font-semibold text-[var(--cp-text)]">{{ rtrim(rtrim(number_format($score->points_earned, 2), '0'), '.') }}</span>
                                                    <span class="text-[var(--cp-text-muted)]">/ {{ rtrim(rtrim(number_format($assessment->max_points, 2), '0'), '.') }}</span>
                                                @else
                                                    <span class="text-[var(--cp-text-muted)] font-sans">Not graded</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-xs text-[var(--cp-text-muted)]">{{ $score?->remarks ?: '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-4 text-center text-xs text-[var(--cp-text-muted)]">
                                                No published assessments for this class yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 text-center text-sm text-[var(--cp-text-muted)]">
                        No class enrollments recorded yet.
                    </div>
                @endforelse
            </section>

            <section class="space-y-4" aria-labelledby="portal-report-cards-heading">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="portal-report-cards-heading" class="text-lg font-semibold text-[var(--cp-text)]">Report Cards</h2>
                        <p class="mt-1 text-xs text-[var(--cp-text-muted)]">Download a PDF of published grades and attendance for a term.</p>
                    </div>
                    @if ($reportCardTerms->isNotEmpty())
                        <form method="POST" action="{{ route('portal.report-cards.store') }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <div>
                                <label for="portal_report_term" class="block text-xs font-medium text-[var(--cp-text)]">Term</label>
                                <select id="portal_report_term" name="term_id" required class="mt-1 block rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                                    @foreach ($reportCardTerms as $term)
                                        <option value="{{ $term->id }}">{{ $term->schoolYear->name }} — {{ $term->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                                Generate Report Card
                            </button>
                        </form>
                    @endif
                </div>
                @error('term_id')
                    <p role="alert" class="text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                @enderror

                <livewire:reports.report-export-list :student-id="$selectedStudent->id" :key="'portal-reports-'.$selectedStudent->id" />
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <section class="lg:col-span-2 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                        <h2 class="text-base font-semibold text-[var(--cp-text)]">Recent Attendance Log</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Date</th>
                                    <th class="px-4 py-2 font-medium">Class</th>
                                    <th class="px-4 py-2 font-medium">Status</th>
                                    <th class="px-4 py-2 font-medium">Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--cp-border)]">
                                @forelse ($portalData['attendanceHistory'] as $record)
                                    <tr>
                                        <td class="px-4 py-2 text-xs text-[var(--cp-text-muted)] whitespace-nowrap">
                                            {{ $record->attendanceSession->recorded_date->toFormattedDateString() }}
                                        </td>
                                        <td class="px-4 py-2 font-medium text-[var(--cp-text)]">
                                            {{ $record->schoolClass->subject->code }} · {{ $record->schoolClass->subject->name }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <x-attendance-badge :status="$record->status" />
                                        </td>
                                        <td class="px-4 py-2 text-xs text-[var(--cp-text-muted)]">{{ $record->remarks ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-xs text-[var(--cp-text-muted)]">
                                            No attendance records yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                        <h2 class="text-base font-semibold text-[var(--cp-text)]">Linked Guardians</h2>
                    </div>
                    <div class="divide-y divide-[var(--cp-border)]">
                        @forelse ($selectedStudent->guardians as $guardian)
                            <div class="px-5 py-3 space-y-0.5">
                                <div class="text-sm font-medium text-[var(--cp-text)]">
                                    {{ $guardian->fullName() }}
                                    <span class="ml-1 text-xs text-[var(--cp-text-muted)]">({{ $guardian->pivot->relationship->label() }})</span>
                                </div>
                                <div class="text-xs text-[var(--cp-text-muted)]">{{ $guardian->email ?? 'No email' }}</div>
                                @if ($guardian->phone)
                                    <div class="text-xs text-[var(--cp-text-muted)]">{{ $guardian->phone }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="px-5 py-4 text-xs text-[var(--cp-text-muted)]">No guardians linked.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-layouts.app>
