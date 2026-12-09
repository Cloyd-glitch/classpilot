<?php

namespace App\Services\Reports;

use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Jobs\GenerateReportExportJob;
use App\Models\ReportExport;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonInterface;

class ReportExportRequester
{
    public function reportCardForStudent(User $user, Student $student, Term $term): ReportExport
    {
        return $this->queue($user, [
            'type' => ReportType::ReportCard,
            'title' => "Report card - {$student->fullName()} - {$term->name}",
            'term_id' => $term->id,
            'student_id' => $student->id,
        ]);
    }

    public function reportCardsForSection(User $user, Section $section, Term $term): ReportExport
    {
        return $this->queue($user, [
            'type' => ReportType::ReportCard,
            'title' => "Report cards - {$section->name} - {$term->name}",
            'term_id' => $term->id,
            'section_id' => $section->id,
        ]);
    }

    public function attendanceSummary(
        User $user,
        SchoolClass $schoolClass,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
    ): ReportExport {
        $schoolClass->loadMissing(['subject', 'section']);

        return $this->queue($user, [
            'type' => ReportType::AttendanceSummary,
            'title' => "Attendance summary - {$schoolClass->subject->code} {$schoolClass->section->name}",
            'school_class_id' => $schoolClass->id,
            'date_from' => $from,
            'date_to' => $to,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function queue(User $user, array $attributes): ReportExport
    {
        $reportExport = ReportExport::query()->create([
            ...$attributes,
            'school_id' => $user->school_id,
            'requested_by_user_id' => $user->id,
            'status' => ReportExportStatus::Pending,
            'disk' => (string) config('reports.disk'),
        ]);

        GenerateReportExportJob::dispatch($reportExport->id, $reportExport->school_id)->afterCommit();

        return $reportExport;
    }
}
