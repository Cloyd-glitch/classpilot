<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\Announcement;
use App\Models\Invitation;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\AttendanceSummaryService;
use App\Services\Calendar\EventRecurrenceExpander;
use App\Services\Communication\TenantScopeVisibility;
use App\Services\Portal\StudentPortalService;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        EventRecurrenceExpander $expander,
        TenantScopeVisibility $visibility,
        StudentPortalService $portalService,
        AttendanceSummaryService $attendanceSummaryService,
    ): Response {
        /** @var User $user */
        $user = $request->user();
        $school = $tenantContext->school();
        $timezone = $school?->timezone ?? 'UTC';
        $now = CarbonImmutable::now($timezone);

        $visibleEvents = $user->can('viewAny', SchoolEvent::class)
            ? SchoolEvent::query()
                ->with(['section', 'schoolClass.subject'])
                ->get()
                ->filter(static fn (SchoolEvent $event): bool => $visibility->canViewEvent($user, $event))
            : collect();

        $upcomingEvents = $expander
            ->expandMany($visibleEvents, $now->startOfDay(), $now->addDays(14)->endOfDay(), $timezone)
            ->take(5)
            ->values();

        $recentAnnouncements = $user->can('viewAny', Announcement::class)
            ? Announcement::query()
                ->published()
                ->with(['author', 'section', 'schoolClass.subject'])
                ->orderByDesc('is_pinned')
                ->latest('published_at')
                ->latest('id')
                ->get()
                ->filter(static fn (Announcement $announcement): bool => $visibility->canViewAnnouncement($user, $announcement))
                ->take(4)
                ->values()
            : collect();

        $portalStudents = $user->can('viewPortal', Student::class)
            ? $portalService->accessibleStudents($user)
            : collect();
        $primaryPortalStudent = $portalStudents->first();

        $canManageTeam = $user->can('viewAny', User::class);
        $canViewPortal = $user->can('viewPortal', Student::class);

        return Inertia::render('dashboard/Dashboard', [
            'dashboard' => [
                'roleLabel' => $user->role->label(),
                'schoolName' => $school?->name,
                'schoolSlug' => $school?->slug,
                'timezone' => $timezone,
                'activeMembersCount' => User::query()->where('is_active', true)->count(),
                'pendingInvitationsCount' => $canManageTeam
                    ? Invitation::query()->pending()->count()
                    : null,
                'canManageTeam' => $canManageTeam,
                'canViewPortal' => $canViewPortal,
                'isParent' => $user->isParent(),
                'portalStudentsCount' => $portalStudents->count(),
                'portal' => $primaryPortalStudent !== null ? [
                    'studentId' => $primaryPortalStudent->id,
                    'studentName' => $primaryPortalStudent->fullName(),
                    'enrolledCount' => $primaryPortalStudent->enrollments()
                        ->where('status', EnrollmentStatus::Enrolled)
                        ->count(),
                    'attendanceRate' => $attendanceSummaryService
                        ->forStudent($primaryPortalStudent)['rate'] ?? null,
                ] : null,
                'events' => $upcomingEvents->map(fn (array $occurrence): array => $this->eventProps($occurrence))->all(),
                'announcements' => $recentAnnouncements->map(fn (Announcement $announcement): array => [
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'isPinned' => (bool) $announcement->is_pinned,
                    'audience' => $announcement->audienceSummary(),
                    'author' => $announcement->author->name,
                ])->all(),
            ],
        ]);
    }

    /**
     * @param  array{event: SchoolEvent, starts_at: CarbonImmutable}  $occurrence
     * @return array{title: string, category: string, categoryLabel: string, startsAt: string, location: ?string, scope: string}
     */
    private function eventProps(array $occurrence): array
    {
        /** @var SchoolEvent $event */
        $event = $occurrence['event'];
        /** @var CarbonImmutable $startsAt */
        $startsAt = $occurrence['starts_at'];
        $category = $event->category;

        return [
            'title' => $event->title,
            'category' => $category->value,
            'categoryLabel' => $category->label(),
            'startsAt' => $startsAt->format('D, M j · g:i A'),
            'location' => $event->location,
            'scope' => $event->scopeLabel(),
        ];
    }
}
