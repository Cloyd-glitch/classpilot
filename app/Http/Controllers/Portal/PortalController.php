<?php

namespace App\Http\Controllers\Portal;

use App\Enums\ReportExportStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AttendanceRecord;
use App\Models\GuardianStudent;
use App\Models\ReportExport;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\Portal\StudentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function index(Request $request, StudentPortalService $portalService): Response
    {
        Gate::authorize('viewPortal', Student::class);

        /** @var User $user */
        $user = $request->user();
        $students = $portalService->accessibleStudents($user);

        $selectedStudent = null;
        $requestedStudentId = $request->integer('student_id');

        if ($requestedStudentId > 0) {
            $selectedStudent = Student::query()->findOrFail($requestedStudentId);
            Gate::authorize('view', $selectedStudent);
        } elseif ($students->isNotEmpty()) {
            $selectedStudent = $students->first();
            Gate::authorize('view', $selectedStudent);
        }

        $portalData = $selectedStudent !== null
            ? $portalService->buildForStudent($selectedStudent)
            : null;

        $reportExports = null;
        if ($selectedStudent !== null) {
            $reportExports = ReportExport::query()
                ->with('requestedBy')
                ->latest('id')
                ->where('student_id', $selectedStudent->id)
                ->where('requested_by_user_id', $user->id)
                ->paginate(10)
                ->withQueryString();

            $reportExports->setCollection(
                $reportExports->getCollection()
                    ->filter(fn (ReportExport $reportExport): bool => $user->can('view', $reportExport))
                    ->values(),
            );
        }

        return Inertia::render('portal/Index', [
            'isParent' => $user->isParent(),
            'students' => $students->map(fn (Student $student): array => [
                'id' => $student->id,
                'fullName' => $student->fullName(),
                'studentNumber' => $student->student_number,
            ])->values()->all(),
            'selectedStudent' => $selectedStudent !== null ? [
                'id' => $selectedStudent->id,
                'fullName' => $selectedStudent->fullName(),
                'studentNumber' => $selectedStudent->student_number,
                'sectionLabel' => $selectedStudent->section !== null
                    ? $selectedStudent->section->gradeLevel->name.' — '.$selectedStudent->section->name
                    : 'No section assigned',
                'statusLabel' => $selectedStudent->status->label(),
            ] : null,
            'reportCardTerms' => $selectedStudent !== null
                ? Term::query()
                    ->with('schoolYear')
                    ->whereHas('schoolYear')
                    ->whereIn('id', SchoolClass::query()
                        ->whereHas('enrollments', fn ($query) => $query->where('student_id', $selectedStudent->id))
                        ->select('term_id'))
                    ->orderByDesc('is_current')
                    ->orderByDesc('starts_on')
                    ->get()
                    ->map(fn (Term $term): array => [
                        'id' => $term->id,
                        'label' => "{$term->schoolYear->name} — {$term->name}",
                    ])->values()->all()
                : [],
            'portalData' => $portalData !== null ? $this->serializePortalData($portalData) : null,
            'reportExports' => $reportExports !== null ? [
                'data' => $reportExports->getCollection()->map(fn (ReportExport $reportExport): array => [
                    'id' => $reportExport->id,
                    'title' => $reportExport->title,
                    'typeLabel' => $reportExport->type->label(),
                    'dateRange' => $reportExport->date_from !== null || $reportExport->date_to !== null
                        ? ($reportExport->date_from?->toFormattedDateString() ?? 'Start').' – '.($reportExport->date_to?->toFormattedDateString() ?? 'Today')
                        : null,
                    'requestedAt' => $reportExport->created_at->diffForHumans(),
                    'status' => $reportExport->status->value,
                    'statusLabel' => $reportExport->status->label(),
                    'isInProgress' => $reportExport->status->isInProgress(),
                    'isCompleted' => $reportExport->status === ReportExportStatus::Completed,
                    'errorMessage' => $reportExport->error_message,
                    'isDownloadable' => $reportExport->isDownloadable(),
                    'downloadUrl' => route('reports.download', $reportExport),
                ])->values()->all(),
                'currentPage' => $reportExports->currentPage(),
                'lastPage' => $reportExports->lastPage(),
                'hasExportsInProgress' => $reportExports->getCollection()->contains(
                    fn (ReportExport $reportExport): bool => $reportExport->status->isInProgress(),
                ),
            ] : null,
        ]);
    }

    /**
     * @param  array{
     *   student: Student,
     *   attendanceSummary: array{present: int, late: int, absent: int, excused: int, total: int, rate: float|null},
     *   attendanceHistory: Collection<int, AttendanceRecord>,
     *   classCards: Collection<int, array{
     *     enrollment_id: int,
     *     schoolClass: SchoolClass,
     *     status_label: string,
     *     gradeSummary: array{percentage: float|null, letter_grade: string|null, categories: array<int, array{category_id: int, name: string, weight: float, percentage: float|null, earned: float, max_points: float, graded_count: int, total_count: int}>},
     *     assessments: Collection<int, array{assessment: Assessment, score: AssessmentScore|null}>
     *   }>
     * }  $portalData
     * @return array<string, mixed>
     */
    private function serializePortalData(array $portalData): array
    {
        $student = $portalData['student'];

        $guardianLinks = GuardianStudent::query()
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('guardian_id');

        return [
            'attendanceSummary' => $portalData['attendanceSummary'],
            'attendanceHistory' => $portalData['attendanceHistory']
                ->map(fn ($record): array => [
                    'dateLabel' => $record->attendanceSession->recorded_date->toFormattedDateString(),
                    'classLabel' => $record->schoolClass->subject->code.' · '.$record->schoolClass->subject->name,
                    'status' => $record->status->value,
                    'statusLabel' => $record->status->label(),
                    'remarks' => $record->remarks,
                ])->values()->all(),
            'classCards' => $portalData['classCards']
                ->map(function (array $card): array {
                    $schoolClass = $card['schoolClass'];
                    $grade = $card['gradeSummary'];

                    return [
                        'subjectCode' => $schoolClass->subject->code,
                        'subjectName' => $schoolClass->subject->name,
                        'termName' => $schoolClass->term->name,
                        'teacherName' => $schoolClass->teacher->name,
                        'room' => $schoolClass->room,
                        'statusLabel' => $card['status_label'],
                        'percentage' => $grade['percentage'],
                        'percentageLabel' => $grade['percentage'] !== null
                            ? number_format($grade['percentage'], 2).'%'
                            : null,
                        'letterGrade' => $grade['letter_grade'],
                        'categories' => array_map(static fn (array $category): array => [
                            'name' => $category['name'],
                            'weightLabel' => number_format($category['weight'], 0),
                            'percentageLabel' => $category['percentage'] !== null
                                ? number_format($category['percentage'], 1).'%'
                                : null,
                        ], $grade['categories']),
                        'assessments' => $card['assessments']
                            ->map(fn (array $row): array => [
                                'title' => $row['assessment']->title,
                                'categoryName' => $row['assessment']->category->name,
                                'dueDateLabel' => $row['assessment']->due_date?->toFormattedDateString() ?? '—',
                                'maxPointsLabel' => self::trimNumber($row['assessment']->max_points),
                                'score' => $row['score'] !== null ? [
                                    'isExcused' => (bool) $row['score']->is_excused,
                                    'pointsEarnedLabel' => $row['score']->points_earned !== null
                                        ? self::trimNumber((float) $row['score']->points_earned)
                                        : null,
                                    'remarks' => $row['score']->remarks,
                                ] : null,
                            ])->values()->all(),
                    ];
                })->values()->all(),
            'guardians' => $student->guardians->map(function ($guardian) use ($guardianLinks): array {
                $link = $guardianLinks->get($guardian->id);

                return [
                    'fullName' => $guardian->fullName(),
                    'relationshipLabel' => $link?->relationship?->label() ?? 'Guardian',
                    'email' => $guardian->email,
                    'phone' => $guardian->phone,
                ];
            })->values()->all(),
        ];
    }

    private static function trimNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }
}
