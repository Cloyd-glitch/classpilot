<?php

namespace App\Jobs;

use App\Enums\StudentImportRowStatus;
use App\Enums\StudentImportStatus;
use App\Models\School;
use App\Models\StudentImport;
use App\Models\StudentImportRow;
use App\Services\Students\StudentImportCsvValidator;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ParseStudentImportPreviewJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $studentImportId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext, StudentImportCsvValidator $validator): void
    {
        $school = School::query()->findOrFail($this->schoolId);

        $tenantContext->runForSchool($school, function () use ($school, $validator): void {
            $import = StudentImport::query()->findOrFail($this->studentImportId);
            $disk = Storage::disk(config('filesystems.default'));
            $stream = $disk->readStream($import->storage_path);

            if ($stream === false) {
                $import->update([
                    'status' => StudentImportStatus::Failed,
                    'error_summary' => 'Uploaded CSV file could not be read from storage.',
                ]);

                return;
            }

            try {
                $headerRow = fgetcsv($stream, 0, ',', '"', '');

                if ($headerRow === false) {
                    $import->update([
                        'status' => StudentImportStatus::Failed,
                        'error_summary' => 'The uploaded CSV file is empty.',
                    ]);

                    return;
                }

                $headers = $validator->normalizeHeaders($headerRow);
                $missingHeaders = $validator->missingRequiredHeaders($headers);

                if ($missingHeaders !== []) {
                    $import->update([
                        'status' => StudentImportStatus::Failed,
                        'error_summary' => 'Missing required column(s): '.implode(', ', $missingHeaders),
                    ]);

                    return;
                }

                $validator->loadSchoolContext();

                DB::transaction(function () use ($stream, $headers, $validator, $school, $import): void {
                    StudentImportRow::query()
                        ->where('student_import_id', $import->id)
                        ->delete();

                    $rowsBuffer = [];
                    $rowNumber = 1;
                    $totalRows = 0;
                    $validRows = 0;
                    $errorRows = 0;
                    $now = now();

                    while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                        $rowNumber++;

                        if (count($values) === 1 && trim((string) $values[0]) === '') {
                            continue;
                        }

                        $rawData = [];
                        foreach ($headers as $index => $headerName) {
                            if ($headerName === '') {
                                continue;
                            }

                            $rawData[$headerName] = isset($values[$index]) ? (string) $values[$index] : '';
                        }

                        $result = $validator->validateRow($rawData);
                        $totalRows++;

                        if ($result['is_valid']) {
                            $validRows++;
                        } else {
                            $errorRows++;
                        }

                        $rowsBuffer[] = [
                            'school_id' => $school->id,
                            'student_import_id' => $import->id,
                            'row_number' => $rowNumber,
                            'raw_data' => json_encode($rawData, JSON_THROW_ON_ERROR),
                            'normalized_data' => json_encode($result['normalized'], JSON_THROW_ON_ERROR),
                            'errors' => json_encode($result['errors'], JSON_THROW_ON_ERROR),
                            'is_valid' => $result['is_valid'],
                            'status' => $result['is_valid']
                                ? StudentImportRowStatus::Pending->value
                                : StudentImportRowStatus::Error->value,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        if (count($rowsBuffer) >= 200) {
                            StudentImportRow::query()->insert($rowsBuffer);
                            $rowsBuffer = [];
                        }
                    }

                    if ($rowsBuffer !== []) {
                        StudentImportRow::query()->insert($rowsBuffer);
                    }

                    if ($totalRows === 0) {
                        $import->update([
                            'status' => StudentImportStatus::Failed,
                            'total_rows' => 0,
                            'valid_rows' => 0,
                            'error_rows' => 0,
                            'error_summary' => 'The CSV file contains headers but no student rows.',
                        ]);

                        return;
                    }

                    $import->update([
                        'status' => StudentImportStatus::PreviewReady,
                        'total_rows' => $totalRows,
                        'valid_rows' => $validRows,
                        'error_rows' => $errorRows,
                        'error_summary' => null,
                    ]);
                });
            } catch (Throwable $exception) {
                $import->update([
                    'status' => StudentImportStatus::Failed,
                    'error_summary' => 'Failed to parse CSV: '.$exception->getMessage(),
                ]);
            } finally {
                fclose($stream);
            }
        });
    }
}
