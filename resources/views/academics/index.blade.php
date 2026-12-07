<x-layouts.app title="Academic Structure">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Academic Structure</h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Configure school years, terms, grade levels, sections, and subjects before scheduling classes.
                </p>
            </div>
            <a href="{{ route('classes.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                Manage Classes
            </a>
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
            {{-- School Years --}}
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">School Years</h2>
                </div>
                <form method="POST" action="{{ route('academics.school-years.store') }}" class="p-5 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-4">
                        <label for="sy_name" class="block text-xs font-medium text-[var(--cp-text)]">Name</label>
                        <input id="sy_name" name="name" type="text" required placeholder="2026-2027" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="sy_start" class="block text-xs font-medium text-[var(--cp-text)]">Starts</label>
                        <input id="sy_start" name="starts_on" type="date" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="sy_end" class="block text-xs font-medium text-[var(--cp-text)]">Ends</label>
                        <input id="sy_end" name="ends_on" type="date" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add
                        </button>
                    </div>
                    <div class="sm:col-span-12 flex items-center gap-2">
                        <input id="sy_current" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-[var(--cp-border)]">
                        <label for="sy_current" class="text-xs text-[var(--cp-text-muted)]">Set as current school year</label>
                    </div>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                            <tr>
                                <th class="px-4 py-2 font-medium">Year</th>
                                <th class="px-4 py-2 font-medium">Dates</th>
                                <th class="px-4 py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cp-border)]">
                            @forelse ($schoolYears as $year)
                                <tr>
                                    <td class="px-4 py-2 font-medium">
                                        {{ $year->name }}
                                        @if ($year->is_current)
                                            <span class="ml-1 inline-flex px-2 py-0.5 text-xs rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]">Current</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $year->starts_on->toDateString() }} → {{ $year->ends_on->toDateString() }}</td>
                                    <td class="px-4 py-2 text-right space-x-1 whitespace-nowrap">
                                        @if (! $year->is_current)
                                            <form method="POST" action="{{ route('academics.school-years.current', $year) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">Set current</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('academics.school-years.destroy', $year) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">No school years yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Terms --}}
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Terms / Grading Periods</h2>
                </div>
                <form method="POST" action="{{ route('academics.terms.store') }}" class="p-5 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-5">
                        <label for="term_year" class="block text-xs font-medium text-[var(--cp-text)]">School Year</label>
                        <select id="term_year" name="school_year_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            @foreach ($schoolYears as $year)
                                <option value="{{ $year->id }}">{{ $year->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-5">
                        <label for="term_name" class="block text-xs font-medium text-[var(--cp-text)]">Term Name</label>
                        <input id="term_name" name="name" type="text" required placeholder="Quarter 1" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="term_seq" class="block text-xs font-medium text-[var(--cp-text)]">Order</label>
                        <input id="term_seq" name="sequence" type="number" min="1" max="20" value="1" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-5">
                        <label for="term_start" class="block text-xs font-medium text-[var(--cp-text)]">Starts</label>
                        <input id="term_start" name="starts_on" type="date" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-5">
                        <label for="term_end" class="block text-xs font-medium text-[var(--cp-text)]">Ends</label>
                        <input id="term_end" name="ends_on" type="date" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add
                        </button>
                    </div>
                    <div class="sm:col-span-12 flex items-center gap-2">
                        <input id="term_current" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-[var(--cp-border)]">
                        <label for="term_current" class="text-xs text-[var(--cp-text-muted)]">Set as current term</label>
                    </div>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                            <tr>
                                <th class="px-4 py-2 font-medium">Term</th>
                                <th class="px-4 py-2 font-medium">Year</th>
                                <th class="px-4 py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cp-border)]">
                            @forelse ($terms as $term)
                                <tr>
                                    <td class="px-4 py-2 font-medium">
                                        {{ $term->name }}
                                        @if ($term->is_current)
                                            <span class="ml-1 inline-flex px-2 py-0.5 text-xs rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]">Current</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $term->schoolYear->name }}</td>
                                    <td class="px-4 py-2 text-right space-x-1 whitespace-nowrap">
                                        @if (! $term->is_current)
                                            <form method="POST" action="{{ route('academics.terms.current', $term) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">Set current</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('academics.terms.destroy', $term) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">No terms yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Grade Levels --}}
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Grade Levels</h2>
                </div>
                <form method="POST" action="{{ route('academics.grade-levels.store') }}" class="p-5 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-5">
                        <label for="gl_name" class="block text-xs font-medium text-[var(--cp-text)]">Name</label>
                        <input id="gl_name" name="name" type="text" required placeholder="Grade 7" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="gl_code" class="block text-xs font-medium text-[var(--cp-text)]">Code</label>
                        <input id="gl_code" name="code" type="text" required placeholder="G7" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="gl_order" class="block text-xs font-medium text-[var(--cp-text)]">Order</label>
                        <input id="gl_order" name="sort_order" type="number" min="0" max="100" value="7" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add
                        </button>
                    </div>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                            <tr>
                                <th class="px-4 py-2 font-medium">Code</th>
                                <th class="px-4 py-2 font-medium">Name</th>
                                <th class="px-4 py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cp-border)]">
                            @forelse ($gradeLevels as $level)
                                <tr>
                                    <td class="px-4 py-2 font-medium">{{ $level->code }}</td>
                                    <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $level->name }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('academics.grade-levels.destroy', $level) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">No grade levels yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Subjects --}}
            <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">Subjects</h2>
                </div>
                <form method="POST" action="{{ route('academics.subjects.store') }}" class="p-5 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-4">
                        <label for="subj_code" class="block text-xs font-medium text-[var(--cp-text)]">Code</label>
                        <input id="subj_code" name="code" type="text" required placeholder="MATH-7" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-6">
                        <label for="subj_name" class="block text-xs font-medium text-[var(--cp-text)]">Subject Name</label>
                        <input id="subj_name" name="name" type="text" required placeholder="Mathematics 7" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Add
                        </button>
                    </div>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                            <tr>
                                <th class="px-4 py-2 font-medium">Code</th>
                                <th class="px-4 py-2 font-medium">Name</th>
                                <th class="px-4 py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cp-border)]">
                            @forelse ($subjects as $subject)
                                <tr>
                                    <td class="px-4 py-2 font-medium">{{ $subject->code }}</td>
                                    <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $subject->name }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('academics.subjects.destroy', $subject) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">No subjects yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Sections --}}
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)]">
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Sections</h2>
            </div>
            <form method="POST" action="{{ route('academics.sections.store') }}" class="p-5 border-b border-[var(--cp-border)] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-3">
                    <label for="sec_year" class="block text-xs font-medium text-[var(--cp-text)]">School Year</label>
                    <select id="sec_year" name="school_year_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        @foreach ($schoolYears as $year)
                            <option value="{{ $year->id }}">{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="sec_grade" class="block text-xs font-medium text-[var(--cp-text)]">Grade Level</label>
                    <select id="sec_grade" name="grade_level_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        @foreach ($gradeLevels as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="sec_name" class="block text-xs font-medium text-[var(--cp-text)]">Section Name</label>
                    <input id="sec_name" name="name" type="text" required placeholder="Section A" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="sec_adviser" class="block text-xs font-medium text-[var(--cp-text)]">Adviser</label>
                    <select id="sec_adviser" name="adviser_user_id" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                        <option value="">Unassigned</option>
                        @foreach ($staffTeachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-1">
                    <label for="sec_cap" class="block text-xs font-medium text-[var(--cp-text)]">Cap</label>
                    <input id="sec_cap" name="capacity" type="number" min="1" max="500" placeholder="35" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                        Add Section
                    </button>
                </div>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                        <tr>
                            <th class="px-4 py-2 font-medium">Section</th>
                            <th class="px-4 py-2 font-medium">Grade Level</th>
                            <th class="px-4 py-2 font-medium">School Year</th>
                            <th class="px-4 py-2 font-medium">Adviser</th>
                            <th class="px-4 py-2 font-medium">Capacity</th>
                            <th class="px-4 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($sections as $section)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $section->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $section->gradeLevel->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $section->schoolYear->name }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $section->adviser?->name ?? 'Unassigned' }}</td>
                                <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $section->capacity ?? '—' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <form method="POST" action="{{ route('academics.sections.destroy', $section) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">Archive</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-4 text-center text-[var(--cp-text-muted)]">No sections yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
