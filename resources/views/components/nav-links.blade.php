@props([
    'user',
    'school' => null,
    'mobile' => false,
])

@php
    $baseClass = $mobile
        ? 'px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] shrink-0'
        : 'px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)]';
    $activeClass = 'bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]';
    $idleClass = 'text-[var(--cp-text-muted)] hover:text-[var(--cp-text)] hover:bg-[var(--cp-surface-muted)]';
@endphp

@if ($user->isSuperAdmin())
    <a href="{{ route('admin.schools.index') }}" class="{{ $baseClass }} {{ request()->routeIs('admin.schools.*') ? $activeClass : $idleClass }}">
        Schools
    </a>
@else
    <a href="{{ route('dashboard') }}" class="{{ $baseClass }} {{ request()->routeIs('dashboard') ? $activeClass : $idleClass }}">
        Dashboard
    </a>

    @can('viewPortal', \App\Models\Student::class)
        <a href="{{ route('portal.index') }}" class="{{ $baseClass }} {{ request()->routeIs('portal.*') ? $activeClass : $idleClass }}">
            {{ $user->isParent() ? 'Family Portal' : 'My Portal' }}
        </a>
    @endcan

    @can('viewAny', \App\Models\SchoolEvent::class)
        <a href="{{ route('calendar.index') }}" class="{{ $baseClass }} {{ request()->routeIs('calendar.*') ? $activeClass : $idleClass }}">
            Calendar
        </a>
    @endcan

    @can('viewAny', \App\Models\Announcement::class)
        <a href="{{ route('announcements.index') }}" class="{{ $baseClass }} {{ request()->routeIs('announcements.*') ? $activeClass : $idleClass }}">
            Announcements
        </a>
    @endcan

    @can('viewAny', \App\Models\SchoolClass::class)
        <a href="{{ route('classes.index') }}" class="{{ $baseClass }} {{ request()->routeIs('classes.*') ? $activeClass : $idleClass }}">
            Classes
        </a>
    @endcan

    @can('viewAny', \App\Models\Student::class)
        <a href="{{ route('students.index') }}" class="{{ $baseClass }} {{ request()->routeIs('students.*') ? $activeClass : $idleClass }}">
            Students
        </a>
    @endcan

    @can('viewAny', \App\Models\ReportExport::class)
        <a href="{{ route('reports.index') }}" class="{{ $baseClass }} {{ request()->routeIs('reports.*') ? $activeClass : $idleClass }}">
            Reports
        </a>
    @endcan

    @can('viewAny', \App\Models\SchoolYear::class)
        <a href="{{ route('academics.index') }}" class="{{ $baseClass }} {{ request()->routeIs('academics.*') ? $activeClass : $idleClass }}">
            Academics
        </a>
    @endcan

    @can('viewAny', \App\Models\User::class)
        <a href="{{ route('team.index') }}" class="{{ $baseClass }} {{ request()->routeIs('team.*') ? $activeClass : $idleClass }}">
            Team &amp; Invitations
        </a>
    @endcan

    @can('viewAny', \App\Models\AuditLog::class)
        <a href="{{ route('audit-logs.index') }}" class="{{ $baseClass }} {{ request()->routeIs('audit-logs.*') ? $activeClass : $idleClass }}">
            Audit Log
        </a>
    @endcan

    @if ($school)
        @can('viewSettings', $school)
            <a href="{{ route('settings.school.edit') }}" class="{{ $baseClass }} {{ request()->routeIs('settings.school.*') ? $activeClass : $idleClass }}">
                School Settings
            </a>
        @endcan

        @can('manageBilling', $school)
            <a href="{{ route('billing.edit') }}" class="{{ $baseClass }} {{ request()->routeIs('billing.*') ? $activeClass : $idleClass }}">
                Billing
            </a>
        @endcan
    @endif
@endif
