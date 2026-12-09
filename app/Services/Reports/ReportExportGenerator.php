<?php

namespace App\Services\Reports;

use App\Enums\ReportType;
use App\Models\ReportExport;
use App\Models\Student;
use RuntimeException;

class ReportExportGenerator
{
    public function __construct(
        private readonly ReportCardBuilder $reportCardBuilder,
        private readonly AttendanceSummaryReportBuilder $attendanceSummaryReportBuilder,
        private readonly ReportPdfRenderer $pdfRenderer,
    ) {}

    /**
     * Produce the PDF bytes for a report export inside the current tenant scope.
     */
    public function generate(ReportExport $reportExport): string
    {
        return match ($reportExport->type) {
            ReportType::ReportCard => $this->generateReportCards($reportExport),
            ReportType::AttendanceSummary => $this->generateAttendanceSummary($reportExport),
        };
    }

    private function generateReportCards(ReportExport $reportExport): string
    {
        $term = $reportExport->term()->with('schoolYear')->first();

        if ($term === null) {
            throw new RuntimeException('The term for this report card no longer exists.');
        }

        if ($reportExport->student_id !== null) {
            $students = Student::query()->whereKey($reportExport->student_id)->get();
        } elseif ($reportExport->section_id !== null) {
            $students = Student::query()
                ->where('section_id', $reportExport->section_id)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();
        } else {
            throw new RuntimeException('A report card needs a student or a section.');
        }

        return $this->pdfRenderer->render('reports.pdf.report-card', [
            'school' => $reportExport->school,
            'term' => $term,
            'cards' => $this->reportCardBuilder->build($term, $students),
            'generatedAt' => now($reportExport->school->timezone),
        ]);
    }

    private function generateAttendanceSummary(ReportExport $reportExport): string
    {
        $schoolClass = $reportExport->schoolClass()
            ->with(['term.schoolYear', 'section.gradeLevel', 'subject', 'teacher'])
            ->first();

        if ($schoolClass === null) {
            throw new RuntimeException('The class for this attendance summary no longer exists.');
        }

        return $this->pdfRenderer->render('reports.pdf.attendance-summary', [
            'school' => $reportExport->school,
            'schoolClass' => $schoolClass,
            'dateFrom' => $reportExport->date_from,
            'dateTo' => $reportExport->date_to,
            'report' => $this->attendanceSummaryReportBuilder->build(
                $schoolClass,
                $reportExport->date_from,
                $reportExport->date_to,
            ),
            'generatedAt' => now($reportExport->school->timezone),
        ]);
    }
}
