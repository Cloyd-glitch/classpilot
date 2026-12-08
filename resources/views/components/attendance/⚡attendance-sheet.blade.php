<?php

use App\Actions\Attendance\RecordClassAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public int $schoolClassId;

    public string $recordedDate = '';

    public string $notes = '';

    /** @var array<int, array{status: string, remarks: string}> */
    public array $entries = [];

    public ?string $savedMessage = null;

    public function boot(): void
    {
        $context = app(TenantContext::class);

        if ($context->hasSchool()) {
            return;
        }

        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null || ! $user->is_active || $user->isSuperAdmin() || $user->school_id === null) {
            return;
        }

        $school = School::query()->find($user->school_id);

        if ($school !== null && $school->is_active) {
            $context->set($school);
        }
    }

    public function mount(SchoolClass $schoolClass): void
    {
        Gate::authorize('manageAttendance', $schoolClass);

        $this->schoolClassId = $schoolClass->id;
        $timezone = app(TenantContext::class)->school()?->timezone ?? 'UTC';
        $this->recordedDate = now($timezone)->toDateString();

        $this->loadEntriesForDate();
    }

    public function updatedRecordedDate(): void
    {
        $this->savedMessage = null;
        $this->loadEntriesForDate();
    }

    public function loadEntriesForDate(): void
    {
        $schoolClass = $this->schoolClass;
        Gate::authorize('manageAttendance', $schoolClass);

        $enrollments = $this->enrolledStudents;

        $session = AttendanceSession::query()
            ->where('school_class_id', $schoolClass->id)
            ->whereDate('recorded_date', $this->recordedDate)
            ->first();

        $this->notes = $session?->notes ?? '';

        $existingRecords = $session !== null
            ? AttendanceRecord::query()
                ->where('attendance_session_id', $session->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        $nextEntries = [];

        foreach ($enrollments as $enrollment) {
            $record = $existingRecords->get($enrollment->student_id);
            $nextEntries[$enrollment->student_id] = [
                'status' => $record?->status?->value ?? AttendanceStatus::Present->value,
                'remarks' => $record?->remarks ?? '',
            ];
        }

        $this->entries = $nextEntries;
    }

    public function markAllPresent(): void
    {
        foreach ($this->entries as $studentId => $entry) {
            $this->entries[$studentId]['status'] = AttendanceStatus::Present->value;
        }
    }

    public function save(RecordClassAttendanceAction $action): void
    {
        $schoolClass = $this->schoolClass;
        Gate::authorize('manageAttendance', $schoolClass);

        $this->validate([
            'recordedDate' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'entries' => ['array'],
            'entries.*.status' => ['required', 'string', Rule::in(AttendanceStatus::values())],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = auth()->user();

        $action->execute(
            schoolClass: $schoolClass,
            actor: $actor,
            recordedDate: $this->recordedDate,
            entries: $this->entries,
            notes: $this->notes,
        );

        $this->savedMessage = "Attendance saved for {$this->recordedDate}.";
        unset($this->summaries);
    }

    #[Computed]
    public function schoolClass(): SchoolClass
    {
        return SchoolClass::query()->findOrFail($this->schoolClassId);
    }

    /**
     * @return Collection<int, Enrollment>
     */
    #[Computed]
    public function enrolledStudents(): Collection
    {
        return Enrollment::query()
            ->with('student')
            ->where('school_class_id', $this->schoolClassId)
            ->where('status', EnrollmentStatus::Enrolled)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();
    }

    /**
     * @return Collection<int, array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null}>
     */
    #[Computed]
    public function summaries(): Collection
    {
        return app(AttendanceSummaryService::class)->forClass($this->schoolClass);
    }
};
?>

<div class="space-y-6">
    @if ($savedMessage)
        <div role="status" class="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]">
            {{ $savedMessage }}
        </div>
    @endif

    <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[var(--cp-border)] flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="attendance_date" class="block text-xs font-medium text-[var(--cp-text)]">Session Date</label>
                    <input id="attendance_date" type="date" wire:model.live="recordedDate" class="mt-1 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                </div>
                <div class="min-w-60">
                    <label for="session_notes" class="block text-xs font-medium text-[var(--cp-text)]">Session Notes (optional)</label>
                    <input id="session_notes" type="text" wire:model="notes" placeholder="Lab safety quiz, fire drill..." class="mt-1 w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-1.5 text-sm">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="markAllPresent" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                    Mark All Present
                </button>
                <button type="button" wire:click="save" class="px-4 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                    Save Attendance
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Student</th>
                        <th class="px-4 py-2.5 font-medium">Status</th>
                        <th class="px-4 py-2.5 font-medium">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--cp-border)]">
                    @forelse ($this->enrolledStudents as $enrollment)
                        @php($student = $enrollment->student)
                        @php($currentStatus = $entries[$student->id]['status'] ?? \App\Enums\AttendanceStatus::Present->value)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-[var(--cp-text)]">{{ $student->last_name }}, {{ $student->first_name }}</div>
                                <div class="font-mono text-xs text-[var(--cp-text-muted)]">{{ $student->student_number }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Attendance status for {{ $student->fullName() }}">
                                    @foreach (\App\Enums\AttendanceStatus::cases() as $statusOption)
                                        @php($isSelected = $currentStatus === $statusOption->value)
                                        <button
                                            type="button"
                                            wire:click="$set('entries.{{ $student->id }}.status', '{{ $statusOption->value }}')"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-[var(--cp-radius-sm)] border cursor-pointer {{ $isSelected ? $statusOption->badgeClasses() : 'border-[var(--cp-border)] text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]' }}"
                                        >
                                            @switch($statusOption)
                                                @case(\App\Enums\AttendanceStatus::Present)
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                                    @break
                                                @case(\App\Enums\AttendanceStatus::Late)
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" /></svg>
                                                    @break
                                                @case(\App\Enums\AttendanceStatus::Absent)
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>
                                                    @break
                                                @case(\App\Enums\AttendanceStatus::Excused)
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm4.75 6.75a.75.75 0 0 1 1.5 0v2.546l.943-1.048a.75.75 0 0 1 1.114 1.004l-2.25 2.5a.75.75 0 0 1-1.114 0l-2.25-2.5a.75.75 0 1 1 1.114-1.004l.943 1.048V8.75Z" clip-rule="evenodd" /></svg>
                                                    @break
                                            @endswitch
                                            <span>{{ $statusOption->label() }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-2.5">
                                <input
                                    type="text"
                                    wire:model="entries.{{ $student->id }}.remarks"
                                    aria-label="Remarks for {{ $student->fullName() }}"
                                    placeholder="Optional note"
                                    class="w-full min-w-36 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2.5 py-1 text-xs"
                                >
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">
                                No actively enrolled students in this class yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[var(--cp-border)]">
            <h2 class="text-base font-semibold text-[var(--cp-text)]">Term Attendance Summary</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                    <tr>
                        <th class="px-4 py-2 font-medium">Student</th>
                        <th class="px-4 py-2 font-medium">Present</th>
                        <th class="px-4 py-2 font-medium">Late</th>
                        <th class="px-4 py-2 font-medium">Absent</th>
                        <th class="px-4 py-2 font-medium">Excused</th>
                        <th class="px-4 py-2 font-medium">Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--cp-border)]">
                    @foreach ($this->enrolledStudents as $enrollment)
                        @php($summary = $this->summaries->get($enrollment->student_id, ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'total' => 0, 'rate' => null]))
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $enrollment->student->last_name }}, {{ $enrollment->student->first_name }}</td>
                            <td class="px-4 py-2">{{ $summary['present'] }}</td>
                            <td class="px-4 py-2">{{ $summary['late'] }}</td>
                            <td class="px-4 py-2">{{ $summary['absent'] }}</td>
                            <td class="px-4 py-2">{{ $summary['excused'] }}</td>
                            <td class="px-4 py-2 font-medium">{{ $summary['rate'] !== null ? $summary['rate'].'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
