<?php

namespace App\Policies;

use App\Models\ReportExport;
use App\Models\User;
use App\Services\Reports\ReportAccess;

class ReportExportPolicy
{
    public function __construct(
        private readonly ReportAccess $reportAccess,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && ($user->isSchoolAdmin() || $user->isTeacher());
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Admins see every export in their school. Everyone else only sees exports they requested,
     * and only while they still have access to the class, section or student it covers.
     */
    public function view(User $user, ReportExport $reportExport): bool
    {
        if ($user->school_id === null || $user->school_id !== $reportExport->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($reportExport->requested_by_user_id !== $user->id) {
            return false;
        }

        if ($reportExport->student_id !== null) {
            return $reportExport->student !== null
                && $this->reportAccess->canReportOnStudent($user, $reportExport->student);
        }

        if ($reportExport->section_id !== null) {
            return $reportExport->section !== null
                && $this->reportAccess->canReportOnSection($user, $reportExport->section);
        }

        return $reportExport->schoolClass !== null
            && $this->reportAccess->canReportOnClass($user, $reportExport->schoolClass);
    }

    public function delete(User $user, ReportExport $reportExport): bool
    {
        return $this->view($user, $reportExport);
    }
}
