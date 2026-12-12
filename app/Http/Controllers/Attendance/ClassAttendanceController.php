<?php

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\RecordClassAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassAttendanceController extends Controller
{
    public function index(Request $request, SchoolClass $schoolClass): Response
    {
        Gate::authorize('manageAttendance', $schoolClass);

        $schoolClass->load(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher']);

        $contextSchool = app(TenantContext::class)->school();
        $timezone = $contextSchool === null ? 'UTC' : $contextSchool->timezone;
        $defaultDate = now($timezone)->toDateString();

        $date = $request->query('date');
        $recordedDate = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
            ? $date
            : $defaultDate;

        $session = AttendanceSession::query()
            ->where('school_class_id', $schoolClass->id)
            ->whereDate('recorded_date', $recordedDate)
            ->first();

        $existingRecords = $session !== null
            ? AttendanceRecord::query()
                ->where('attendance_session_id', $session->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        $students = Enrollment::query()
            ->with('student')
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();

        $entries = [];
        foreach ($students as $enrollment) {
            $record = $existingRecords->get($enrollment->student_id);
            $entries[$enrollment->student_id] = $record instanceof AttendanceRecord
                ? [
                    'status' => $record->status->value,
                    'remarks' => $record->remarks ?? '',
                ]
                : [
                    'status' => AttendanceStatus::Present->value,
                    'remarks' => '',
                ];
        }

        $summaries = app(AttendanceSummaryService::class)->forClass($schoolClass);

        return Inertia::render('attendance/Index', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'subjectCode' => $schoolClass->subject->code,
                'subjectName' => $schoolClass->subject->name,
                'gradeLevelName' => $schoolClass->section->gradeLevel->name,
                'sectionName' => $schoolClass->section->name,
                'termName' => $schoolClass->term->name,
                'schoolYearName' => $schoolClass->term->schoolYear->name,
                'teacherName' => $schoolClass->teacher->name,
                'room' => $schoolClass->room,
            ],
            'date' => $recordedDate,
            'defaultDate' => $defaultDate,
            'notes' => $session === null ? '' : ($session->notes ?? ''),
            'entries' => $entries,
            'statuses' => array_map(
                static fn (AttendanceStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                AttendanceStatus::cases(),
            ),
            'students' => $students->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->student_id,
                'studentNumber' => $enrollment->student->student_number,
                'studentName' => "{$enrollment->student->last_name}, {$enrollment->student->first_name}",
                'summary' => $summaries->get($enrollment->student_id, [
                    'present' => 0,
                    'late' => 0,
                    'absent' => 0,
                    'excused' => 0,
                    'total' => 0,
                    'rate' => null,
                ]),
            ])->values(),
        ]);
    }

    public function store(Request $request, SchoolClass $schoolClass, RecordClassAttendanceAction $action): RedirectResponse
    {
        Gate::authorize('manageAttendance', $schoolClass);

        $validated = $request->validate([
            'recorded_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'entries' => ['required', 'array'],
            'entries.*.status' => ['required', 'string', Rule::in(AttendanceStatus::values())],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute(
            schoolClass: $schoolClass,
            actor: $actor,
            recordedDate: $validated['recorded_date'],
            entries: $validated['entries'],
            notes: $validated['notes'] ?? null,
        );

        return redirect()
            ->route('classes.attendance.index', ['schoolClass' => $schoolClass, 'date' => $validated['recorded_date']])
            ->with('status', "Attendance saved for {$validated['recorded_date']}.");
    }
}
