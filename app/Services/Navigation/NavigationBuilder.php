<?php

namespace App\Services\Navigation;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the role-aware navigation items shared with Inertia pages.
 *
 * @phpstan-type NavItem array{label: string, href: string, icon: string}
 */
class NavigationBuilder
{
    /**
     * @return list<array{label: string, href: string, icon: string}>
     */
    public function for(?User $user, ?School $school): array
    {
        if ($user === null) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return [$this->item('Schools', 'schools.index', 'school')];
        }

        $items = [
            $this->item('Dashboard', 'dashboard', 'layout-dashboard'),
        ];

        if ($user->can('viewPortal', Student::class)) {
            $items[] = $this->item($user->isParent() ? 'Family Portal' : 'My Portal', 'portal.index', 'home');
        }

        if ($user->can('viewAny', SchoolEvent::class)) {
            $items[] = $this->item('Calendar', 'calendar.index', 'calendar');
        }

        if ($user->can('viewAny', Announcement::class)) {
            $items[] = $this->item('Announcements', 'announcements.index', 'megaphone');
        }

        if ($user->can('viewAny', SchoolClass::class)) {
            $items[] = $this->item('Classes', 'classes.index', 'book-open');
        }

        if ($user->can('viewAny', Student::class)) {
            $items[] = $this->item('Students', 'students.index', 'users');
        }

        if ($user->can('viewAny', ReportExport::class)) {
            $items[] = $this->item('Reports', 'reports.index', 'file-text');
        }

        if ($user->can('viewAny', SchoolYear::class)) {
            $items[] = $this->item('Academics', 'academics.index', 'graduation-cap');
        }

        if ($user->can('viewAny', User::class)) {
            $items[] = $this->item('Team & Invitations', 'team.index', 'user-plus');
        }

        if ($user->can('viewAny', AuditLog::class)) {
            $items[] = $this->item('Audit Log', 'audit-logs.index', 'scroll-text');
        }

        if ($school !== null) {
            if ($user->can('viewSettings', $school)) {
                $items[] = $this->item('School Settings', 'settings.school.edit', 'settings');
            }

            if ($user->can('manageBilling', $school)) {
                $items[] = $this->item('Billing', 'billing.edit', 'credit-card');
            }
        }

        return array_values(array_filter($items));
    }

    /**
     * @return array{label: string, href: string, icon: string}|null
     */
    private function item(string $label, string $routeName, string $icon): ?array
    {
        if (! Route::has($routeName)) {
            return null;
        }

        return [
            'label' => $label,
            'href' => route($routeName),
            'icon' => $icon,
        ];
    }
}
