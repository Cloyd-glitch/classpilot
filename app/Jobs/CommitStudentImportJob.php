<?php

namespace App\Jobs;

use App\Actions\Students\UpsertStudentWithGuardianAction;
use App\Enums\StudentImportRowStatus;
use App\Enums\StudentImportStatus;
use App\Models\School;
use App\Models\StudentImport;
use App\Models\StudentImportRow;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class CommitStudentImportJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $studentImportId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext, UpsertStudentWithGuardianAction $upsertAction): void
    {
        $school = School::query()->findOrFail($this->schoolId);

        $tenantContext->runForSchool($school, function () use ($school, $upsertAction): void {
            $import = StudentImport::query()->findOrFail($this->studentImportId);

            if (! in_array($import->status, [StudentImportStatus::PreviewReady, StudentImportStatus::Processing], true)) {
                return;
            }

            $import->update(['status' => StudentImportStatus::Processing]);

            $importedCount = 0;

            StudentImportRow::query()
                ->where('student_import_id', $import->id)
                ->where('is_valid', true)
                ->where('status', StudentImportRowStatus::Pending)
                ->orderBy('row_number')
                ->chunkById(100, function ($rows) use ($school, $upsertAction, &$importedCount): void {
                    foreach ($rows as $row) {
                        try {
                            $upsertAction->create($school, $row->normalized_data ?? []);
                            $row->update(['status' => StudentImportRowStatus::Imported]);
                            $importedCount++;
                        } catch (Throwable $exception) {
                            $row->update([
                                'is_valid' => false,
                                'status' => StudentImportRowStatus::Error,
                                'errors' => array_values([
                                    ...($row->errors ?? []),
                                    'Import failed: '.$exception->getMessage(),
                                ]),
                            ]);
                        }
                    }
                });

            $finalErrorCount = StudentImportRow::query()
                ->where('student_import_id', $import->id)
                ->where('status', StudentImportRowStatus::Error)
                ->count();

            $import->update([
                'status' => StudentImportStatus::Completed,
                'imported_rows' => $importedCount,
                'error_rows' => $finalErrorCount,
                'completed_at' => now(),
            ]);
        });
    }
}
