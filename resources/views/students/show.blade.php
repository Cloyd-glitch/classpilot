<x-layouts.app :title="$student->fullName()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="font-mono text-xs uppercase tracking-wide text-[var(--cp-text-muted)]">{{ $student->student_number }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--cp-text)]">{{ $student->fullName() }}</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Status: {{ $student->status->label() }}
                    &middot; Section: {{ $student->section ? $student->section->gradeLevel->name.' — '.$student->section->name : 'Unassigned' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('students.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Back to Students
                </a>
                @can('delete', $student)
                    <form method="POST" action="{{ route('students.destroy', $student) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                            Archive Student
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <section class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs text-[var(--cp-text-muted)]">Present</div>
                <div class="mt-1 text-lg font-semibold text-[var(--cp-success)]">{{ $attendanceSummary['present'] }}</div>
            </div>
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs text-[var(--cp-text-muted)]">Late</div>
                <div class="mt-1 text-lg font-semibold text-[var(--cp-warning)]">{{ $attendanceSummary['late'] }}</div>
            </div>
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs text-[var(--cp-text-muted)]">Absent</div>
                <div class="mt-1 text-lg font-semibold text-[var(--cp-danger)]">{{ $attendanceSummary['absent'] }}</div>
            </div>
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs text-[var(--cp-text-muted)]">Excused</div>
                <div class="mt-1 text-lg font-semibold text-[var(--cp-primary)]">{{ $attendanceSummary['excused'] }}</div>
            </div>
            <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4">
                <div class="text-xs text-[var(--cp-text-muted)]">Attendance Rate</div>
                <div class="mt-1 text-lg font-semibold text-[var(--cp-text)]">{{ $attendanceSummary['rate'] !== null ? $attendanceSummary['rate'].'%' : '—' }}</div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @can('update', $student)
                <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Student details</h2>
                    <form method="POST" action="{{ route('students.update', $student) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="edit_number" class="block text-xs font-medium text-[var(--cp-text)]">Student ID</label>
                            <input id="edit_number" name="student_number" type="text" value="{{ old('student_number', $student->student_number) }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="edit_status" class="block text-xs font-medium text-[var(--cp-text)]">Status</label>
                            <select id="edit_status" name="status" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('status', $student->status->value) === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_first" class="block text-xs font-medium text-[var(--cp-text)]">First name</label>
                            <input id="edit_first" name="first_name" type="text" value="{{ old('first_name', $student->first_name) }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="edit_last" class="block text-xs font-medium text-[var(--cp-text)]">Last name</label>
                            <input id="edit_last" name="last_name" type="text" value="{{ old('last_name', $student->last_name) }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="edit_email" class="block text-xs font-medium text-[var(--cp-text)]">Email</label>
                            <input id="edit_email" name="email" type="email" value="{{ old('email', $student->email) }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="edit_section" class="block text-xs font-medium text-[var(--cp-text)]">Section</label>
                            <select id="edit_section" name="section_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                                <option value="">Unassigned</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected((int) old('section_id', $student->section_id) === $section->id)>
                                        {{ $section->gradeLevel->code }} · {{ $section->name }} ({{ $section->schoolYear->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2 pt-2">
                            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </section>
            @endcan

            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Guardians ({{ $student->guardians->count() }})</h2>
                </div>
                <div class="divide-y divide-[var(--cp-border)]">
                    @forelse ($student->guardians as $guardian)
                        <div class="px-5 py-3 flex items-center justify-between gap-4">
                            <div>
                                <div class="text-sm font-medium text-[var(--cp-text)]">
                                    {{ $guardian->fullName() }}
                                    <span class="ml-1 text-xs text-[var(--cp-text-muted)]">({{ $guardian->pivot->relationship->label() }})</span>
                                </div>
                                <div class="text-xs text-[var(--cp-text-muted)]">
                                    {{ $guardian->email ?? 'No email' }} &middot; {{ $guardian->phone ?? 'No phone' }}
                                </div>
                            </div>
                            @can('update', $student)
                                <form method="POST" action="{{ route('students.guardians.destroy', [$student, $guardian]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                        Unlink
                                    </button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <div class="px-5 py-4 text-sm text-[var(--cp-text-muted)]">No guardians linked.</div>
                    @endforelse
                </div>

                @can('update', $student)
                    <form method="POST" action="{{ route('students.guardians.store', $student) }}" class="p-5 border-t border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <div>
                            <label for="g_first" class="block text-xs font-medium text-[var(--cp-text)]">First name</label>
                            <input id="g_first" name="first_name" type="text" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="g_last" class="block text-xs font-medium text-[var(--cp-text)]">Last name</label>
                            <input id="g_last" name="last_name" type="text" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="g_email" class="block text-xs font-medium text-[var(--cp-text)]">Email</label>
                            <input id="g_email" name="email" type="email" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="g_phone" class="block text-xs font-medium text-[var(--cp-text)]">Phone</label>
                            <input id="g_phone" name="phone" type="text" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="g_rel" class="block text-xs font-medium text-[var(--cp-text)]">Relationship</label>
                            <select id="g_rel" name="relationship" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                                @foreach ($relationships as $rel)
                                    <option value="{{ $rel->value }}">{{ $rel->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                Link Guardian
                            </button>
                        </div>
                    </form>
                @endcan
            </section>
        </div>

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Class Enrollments ({{ $student->enrollments->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2 font-medium">Subject</th>
                            <th class="px-4 py-2 font-medium">Term</th>
                            <th class="px-4 py-2 font-medium">Teacher</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 font-medium text-right">Term Grade</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($student->enrollments as $enrollment)
                            @php($grade = $termGrades->get($enrollment->school_class_id, ['percentage' => null, 'letter_grade' => null]))
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $enrollment->schoolClass->subject->code }} · {{ $enrollment->schoolClass->subject->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $enrollment->schoolClass->term->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $enrollment->schoolClass->teacher->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text)]">{{ $enrollment->status->label() }}</td>
                                <td class="px-4 py-2 text-right font-semibold">
                                    {{ $grade['percentage'] !== null ? $grade['percentage'].'% ('.$grade['letter_grade'].')' : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">Not enrolled in any classes yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
