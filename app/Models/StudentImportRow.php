<?php

namespace App\Models;

use App\Enums\StudentImportRowStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'school_id',
    'student_import_id',
    'row_number',
    'raw_data',
    'normalized_data',
    'errors',
    'is_valid',
    'status',
])]
class StudentImportRow extends Model
{
    use BelongsToSchool;

    /**
     * @return array{row_number: 'integer', raw_data: 'array', normalized_data: 'array', errors: 'array', is_valid: 'boolean', status: StudentImportRowStatus::class}
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'raw_data' => 'array',
            'normalized_data' => 'array',
            'errors' => 'array',
            'is_valid' => 'boolean',
            'status' => StudentImportRowStatus::class,
        ];
    }

    /**
     * @return BelongsTo<StudentImport, $this>
     */
    public function studentImport(): BelongsTo
    {
        return $this->belongsTo(StudentImport::class);
    }
}
