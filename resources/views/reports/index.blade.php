@php
    $inputClass = 'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm';
    $labelClass = 'block text-xs font-medium text-[var(--cp-text)]';
    $buttonClass = 'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer';
    $cardClass = 'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
    $isAdmin = auth()->user()->isSchoolAdmin();
@endphp

<x-layouts.app title="Reports">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Reports</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Report cards and attendance summaries are generated in the background and kept for {{ config('reports.retention_days') }} days.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger)]">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="{{ $cardClass }}" aria-labelledby="report-card-heading">
                <h2 id="report-card-heading" class="text-base font-semibold text-[var(--cp-text)]">Report cards</h2>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">
                    Published grades per subject plus term attendance, one page per student.
                    @unless ($isAdmin)
                        Available for sections you advise.
                    @endunless
                </p>

                @if ($sections->isEmpty() && $students->isEmpty())
                    <p class="mt-4 text-sm text-[var(--cp-text-muted)]">
                        {{ $isAdmin ? 'Create a section first to generate report cards.' : 'You are not the adviser of any section yet.' }}
                    </p>
                @elseif ($terms->isEmpty())
                    <p class="mt-4 text-sm text-[var(--cp-text-muted)]">No terms have been set up yet.</p>
                @else
                    <form method="POST" action="{{ route('reports.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="type" value="{{ \App\Enums\ReportType::ReportCard->value }}">
                        <div>
                            <label for="rc_term" class="{{ $labelClass }}">Term</label>
                            <select id="rc_term" name="term_id" required class="{{ $inputClass }}">
                                @foreach ($terms as $term)
                                    <option value="{{ $term->id }}" @selected((int) old('term_id') === $term->id)>{{ $term->schoolYear->name }} — {{ $term->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rc_section" class="{{ $labelClass }}">Whole section</label>
                            <select id="rc_section" name="section_id" class="{{ $inputClass }}">
                                <option value="">— Select a section —</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>{{ $section->gradeLevel->code }} · {{ $section->name }} ({{ $section->schoolYear->name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rc_student" class="{{ $labelClass }}">Or a single student</label>
                            <select id="rc_student" name="student_id" aria-describedby="rc_student_help" class="{{ $inputClass }}">
                                <option value="">— All students in the section —</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}" @selected((int) old('student_id') === $student->id)>{{ $student->last_name }}, {{ $student->first_name }} ({{ $student->student_number }})</option>
                                @endforeach
                            </select>
                            <p id="rc_student_help" class="mt-1 text-xs text-[var(--cp-text-muted)]">Choosing a student overrides the section.</p>
                        </div>
                        <button type="submit" class="{{ $buttonClass }}">Generate Report Cards</button>
                    </form>
                @endif
            </section>

            <section class="{{ $cardClass }}" aria-labelledby="attendance-summary-heading">
                <h2 id="attendance-summary-heading" class="text-base font-semibold text-[var(--cp-text)]">Attendance summary</h2>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">
                    Present, late, absent and excused counts per student for one class.
                </p>

                @if ($schoolClasses->isEmpty())
                    <p class="mt-4 text-sm text-[var(--cp-text-muted)]">
                        {{ $isAdmin ? 'No classes have been scheduled yet.' : 'You have no assigned classes yet.' }}
                    </p>
                @else
                    <form method="POST" action="{{ route('reports.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="type" value="{{ \App\Enums\ReportType::AttendanceSummary->value }}">
                        <div>
                            <label for="as_class" class="{{ $labelClass }}">Class</label>
                            <select id="as_class" name="school_class_id" required class="{{ $inputClass }}">
                                @foreach ($schoolClasses as $schoolClass)
                                    <option value="{{ $schoolClass->id }}" @selected((int) old('school_class_id') === $schoolClass->id)>
                                        {{ $schoolClass->subject->code }} · {{ $schoolClass->section->name }} ({{ $schoolClass->term->schoolYear->name }} — {{ $schoolClass->term->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="as_from" class="{{ $labelClass }}">From (optional)</label>
                                <input id="as_from" type="date" name="date_from" value="{{ old('date_from') }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="as_to" class="{{ $labelClass }}">To (optional)</label>
                                <input id="as_to" type="date" name="date_to" value="{{ old('date_to') }}" class="{{ $inputClass }}">
                            </div>
                        </div>
                        <button type="submit" class="{{ $buttonClass }}">Generate Attendance Summary</button>
                    </form>
                @endif
            </section>
        </div>

        <section class="space-y-3" aria-labelledby="generated-reports-heading">
            <h2 id="generated-reports-heading" class="text-lg font-semibold text-[var(--cp-text)]">
                {{ $isAdmin ? 'Generated reports' : 'My generated reports' }}
            </h2>
            <livewire:reports.report-export-list />
        </section>
    </div>
</x-layouts.app>
