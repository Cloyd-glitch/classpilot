<x-layouts.app title="Students">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Students</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    {{ auth()->user()->isSchoolAdmin() ? 'Student directory, section placement, and guardian contacts.' : 'Students enrolled in your assigned classes.' }}
                </p>
            </div>
            @if (Route::has('students.imports.index') && auth()->user()->can('create', \App\Models\Student::class))
                <a href="{{ route('students.imports.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                    Import CSV
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('students.index') }}" class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="search_q" class="block text-xs font-medium text-[var(--cp-text)]">Search name or student ID</label>
                <input id="search_q" name="q" type="search" value="{{ $search }}" placeholder="Search students..." class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
            </div>
            <div class="sm:col-span-4">
                <label for="filter_section" class="block text-xs font-medium text-[var(--cp-text)]">Section</label>
                <select id="filter_section" name="section_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    <option value="">All sections</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected($selectedSectionId === $section->id)>
                            {{ $section->gradeLevel->code }} · {{ $section->name }} ({{ $section->schoolYear->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                    Filter
                </button>
                @if ($search !== '' || $selectedSectionId > 0)
                    <a href="{{ route('students.index') }}" class="px-3 py-1.5 text-sm rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @can('create', \App\Models\Student::class)
            @if ($errors->any())
                <div role="alert" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger)]">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Add student</h2>
                <form method="POST" action="{{ route('students.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="student_number" class="block text-xs font-medium text-[var(--cp-text)]">Student ID</label>
                        <input id="student_number" name="student_number" type="text" value="{{ old('student_number') }}" required placeholder="STU-101" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="first_name" class="block text-xs font-medium text-[var(--cp-text)]">First name</label>
                        <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="last_name" class="block text-xs font-medium text-[var(--cp-text)]">Last name</label>
                        <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="email" class="block text-xs font-medium text-[var(--cp-text)]">Email (optional)</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="section_id" class="block text-xs font-medium text-[var(--cp-text)]">Section</label>
                        <select id="section_id" name="section_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            <option value="">Unassigned</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>
                                    {{ $section->gradeLevel->code }} · {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="guardian_first_name" class="block text-xs font-medium text-[var(--cp-text-muted)]">Guardian first name (optional)</label>
                        <input id="guardian_first_name" name="guardian_first_name" type="text" value="{{ old('guardian_first_name') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="guardian_last_name" class="block text-xs font-medium text-[var(--cp-text-muted)]">Guardian last name</label>
                        <input id="guardian_last_name" name="guardian_last_name" type="text" value="{{ old('guardian_last_name') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="guardian_email" class="block text-xs font-medium text-[var(--cp-text-muted)]">Guardian email</label>
                        <input id="guardian_email" name="guardian_email" type="email" value="{{ old('guardian_email') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="guardian_phone" class="block text-xs font-medium text-[var(--cp-text-muted)]">Phone</label>
                        <input id="guardian_phone" name="guardian_phone" type="text" value="{{ old('guardian_phone') }}" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full px-4 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add Student
                        </button>
                    </div>
                </form>
            </section>
        @endcan

        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Student ID</th>
                            <th class="px-4 py-2.5 font-medium">Name</th>
                            <th class="px-4 py-2.5 font-medium">Section</th>
                            <th class="px-4 py-2.5 font-medium">Guardians</th>
                            <th class="px-4 py-2.5 font-medium">Status</th>
                            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($students as $student)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs text-[var(--cp-text-muted)]">{{ $student->student_number }}</td>
                                <td class="px-4 py-2.5 font-medium">
                                    <a href="{{ route('students.show', $student) }}" class="text-[var(--cp-primary)] hover:underline">
                                        {{ $student->last_name }}, {{ $student->first_name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                    {{ $student->section ? $student->section->gradeLevel->code.' · '.$student->section->name : 'Unassigned' }}
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">
                                    {{ $student->guardians->map(fn ($g) => $g->fullName())->implode(', ') ?: '—' }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-surface-muted)] text-[var(--cp-text)]">
                                        {{ $student->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <a href="{{ route('students.show', $student) }}" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No students found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($students->hasPages())
                <div class="px-4 py-3 border-t border-[var(--cp-border)]">
                    {{ $students->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
