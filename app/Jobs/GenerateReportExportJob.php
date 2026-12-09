<?php

namespace App\Jobs;

use App\Enums\ReportExportStatus;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Services\Reports\ReportExportGenerator;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GenerateReportExportJob implements ShouldQueue
{
    use Queueable;

    public const FAILURE_MESSAGE = 'The report could not be generated. Please try again.';

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        public readonly int $reportExportId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext, ReportExportGenerator $generator): void
    {
        $school = School::query()->findOrFail($this->schoolId);

        $tenantContext->runForSchool($school, function () use ($generator): void {
            $reportExport = ReportExport::query()->find($this->reportExportId);

            if ($reportExport === null || $reportExport->status !== ReportExportStatus::Pending) {
                return;
            }

            $reportExport->update(['status' => ReportExportStatus::Processing]);

            try {
                $pdf = $generator->generate($reportExport);
                $path = "reports/{$reportExport->school_id}/".Str::uuid().'.pdf';

                if (! Storage::disk($reportExport->disk)->put($path, $pdf)) {
                    throw new RuntimeException("Unable to store report export [{$reportExport->id}].");
                }

                $reportExport->update([
                    'status' => ReportExportStatus::Completed,
                    'storage_path' => $path,
                    'filename' => Str::slug($reportExport->title).'.pdf',
                    'file_size' => strlen($pdf),
                    'error_message' => null,
                    'completed_at' => now(),
                ]);
            } catch (Throwable $exception) {
                report($exception);
                $this->markFailed();
            }
        });
    }

    /**
     * Covers failures outside handle(), such as a worker timeout.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed();
    }

    private function markFailed(): void
    {
        ReportExport::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->schoolId)
            ->whereKey($this->reportExportId)
            ->where('status', '!=', ReportExportStatus::Completed)
            ->update([
                'status' => ReportExportStatus::Failed,
                'error_message' => self::FAILURE_MESSAGE,
                'completed_at' => now(),
            ]);
    }
}
