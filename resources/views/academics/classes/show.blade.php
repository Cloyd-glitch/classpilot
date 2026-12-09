<x-layouts.app :title="$schoolClass->subject->name">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)]">
                    {{ $schoolClass->term->schoolYear->name }} &middot; {{ $schoolClass->term->name }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
                </h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}
                    &middot; Teacher: {{ $schoolClass->teacher->name }}
                    @if ($schoolClass->room)
                        &middot; Room {{ $schoolClass->room }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @can('manageAttendance', $schoolClass)
                    <a href="{{ route('classes.attendance.index', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                        Attendance
                    </a>
                @endcan
                @can('manageGradebook', $schoolClass)
                    <a href="{{ route('classes.gradebook.index', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                        Gradebook
                    </a>
                @endcan
                @can('view', $schoolClass)
                    <a href="{{ route('classes.quizzes.index', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                        Quizzes
                    </a>
                    <a href="{{ route('classes.essay-review.create', $schoolClass) }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                        Essay Review
                    </a>
                @endcan
                @can('create', [\App\Models\Enrollment::class, $schoolClass])
                    <form method="POST" action="{{ route('classes.enrollments.sync-section', $schoolClass) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Enroll Section Roster
                        </button>
                    </form>
                @endcan
                <a href="{{ route('classes.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Back to Classes
                </a>
            </div>
        </div>

        @can('create', [\App\Models\Enrollment::class, $schoolClass])
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Enroll individual student</h2>
                <form method="POST" action="{{ route('classes.enrollments.store', $schoolClass) }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="flex-1 min-w-60">
                        <label for="enroll_student_id" class="block text-xs font-medium text-[var(--cp-text)]">Student</label>
                        <select id="enroll_student_id" name="student_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            <option value="">Select active student...</option>
                            @foreach ($availableStudents as $student)
                                <option value="{{ $student->id }}">{{ $student->last_name }}, {{ $student->first_name }} ({{ $student->student_number }})</option>
                            @endforeach
                        </select>
                        @error('student_id')
                            <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="px-4 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                        Enroll Student
                    </button>
                </form>
            </section>
        @endcan

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Class Roster ({{ $schoolClass->enrollments->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Student ID</th>
                            <th class="px-4 py-2.5 font-medium">Name</th>
                            <th class="px-4 py-2.5 font-medium">Section</th>
                            <th class="px-4 py-2.5 font-medium">Status</th>
                            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($schoolClass->enrollments as $enrollment)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">{{ $enrollment->student->student_number }}</td>
                                <td class="px-4 py-2.5 font-medium">
                                    <a href="{{ route('students.show', $enrollment->student) }}" class="text-[var(--cp-primary)] hover:underline">
                                        {{ $enrollment->student->last_name }}, {{ $enrollment->student->first_name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $enrollment->student->section?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text)]">{{ $enrollment->status->label() }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if ($enrollment->status === \App\Enums\EnrollmentStatus::Enrolled)
                                        @can('update', $enrollment)
                                            <form method="POST" action="{{ route('classes.enrollments.drop', [$schoolClass, $enrollment]) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                                    Drop
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No students enrolled in this class yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
