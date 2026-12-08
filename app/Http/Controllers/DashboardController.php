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
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        EventRecurrenceExpander $expander,
        TenantScopeVisibility $visibility,
        StudentPortalService $portalService,
        AttendanceSummaryService $attendanceSummaryService,
    ): View {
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

        return view('dashboard', [
            'user' => $user,
            'school' => $school,
            'timezone' => $timezone,
            'activeMembersCount' => User::query()->where('is_active', true)->count(),
            'pendingInvitationsCount' => $user->can('viewAny', Invitation::class)
                ? Invitation::query()->pending()->count()
                : 0,
            'upcomingEvents' => $upcomingEvents,
            'recentAnnouncements' => $recentAnnouncements,
            'portalStudents' => $portalStudents,
            'primaryPortalSummary' => $primaryPortalStudent !== null
                ? [
                    'student' => $primaryPortalStudent,
                    'attendance' => $attendanceSummaryService->forStudent($primaryPortalStudent),
                    'enrolledCount' => $primaryPortalStudent->enrollments()
                        ->where('status', EnrollmentStatus::Enrolled)
                        ->count(),
                ]
                : null,
        ]);
    }
}
