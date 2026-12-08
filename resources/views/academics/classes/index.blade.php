<x-layouts.app title="Classes">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                    {{ auth()->user()->isSchoolAdmin() ? 'Classes' : 'My Assigned Classes' }}
                </h1>
                <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                    Subjects taught to sections by assigned teachers per term.
                </p>
            </div>
            @can('viewAny', \App\Models\SchoolYear::class)
                <a href="{{ route('academics.index') }}" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)]">
                    Academic Setup
                </a>
            @endcan
        </div>

        @can('create', \App\Models\SchoolClass::class)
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
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Schedule a class</h2>
                <form method="POST" action="{{ route('classes.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-3">
                        <label for="cls_term" class="block text-xs font-medium text-[var(--cp-text)]">Term</label>
                        <select id="cls_term" name="term_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            @foreach ($terms as $term)
                                <option value="{{ $term->id }}">{{ $term->schoolYear->name }} — {{ $term->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="cls_section" class="block text-xs font-medium text-[var(--cp-text)]">Section</label>
                        <select id="cls_section" name="section_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->gradeLevel->code }} · {{ $section->name }} ({{ $section->schoolYear->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cls_subject" class="block text-xs font-medium text-[var(--cp-text)]">Subject</label>
                        <select id="cls_subject" name="subject_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->code }} · {{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cls_teacher" class="block text-xs font-medium text-[var(--cp-text)]">Teacher</label>
                        <select id="cls_teacher" name="teacher_id" required class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-1">
                        <label for="cls_room" class="block text-xs font-medium text-[var(--cp-text)]">Room</label>
                        <input id="cls_room" name="room" type="text" placeholder="201" class="mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-1">
                        <button type="submit" class="w-full px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Create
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
                            <th class="px-4 py-2.5 font-medium">Subject</th>
                            <th class="px-4 py-2.5 font-medium">Grade &amp; Section</th>
                            <th class="px-4 py-2.5 font-medium">Term</th>
                            <th class="px-4 py-2.5 font-medium">Teacher</th>
                            <th class="px-4 py-2.5 font-medium">Room</th>
                            <th class="px-4 py-2.5 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--cp-border)]">
                        @forelse ($schoolClasses as $schoolClass)
                            <tr>
                                <td class="px-4 py-2.5 font-medium">
                                    <a href="{{ route('classes.show', $schoolClass) }}" class="text-[var(--cp-primary)] hover:underline">
                                        {{ $schoolClass->subject->code }} · {{ $schoolClass->subject->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $schoolClass->section->gradeLevel->name }} — {{ $schoolClass->section->name }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $schoolClass->term->schoolYear->name }} · {{ $schoolClass->term->name }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text)]">{{ $schoolClass->teacher->name }}</td>
                                <td class="px-4 py-2.5 text-[var(--cp-text-muted)]">{{ $schoolClass->room ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('classes.attendance.index', $schoolClass) }}" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                                        Attendance
                                    </a>
                                    <a href="{{ route('classes.gradebook.index', $schoolClass) }}" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                                        Gradebook
                                    </a>
                                    <a href="{{ route('classes.show', $schoolClass) }}" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                                        Open
                                    </a>
                                    @can('delete', $schoolClass)
                                        <form method="POST" action="{{ route('classes.destroy', $schoolClass) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)] cursor-pointer">
                                                Archive
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                    No classes found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
