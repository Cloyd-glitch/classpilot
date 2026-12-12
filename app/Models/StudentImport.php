<?php

namespace App\Models;

use App\Enums\StudentImportStatus;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\StudentImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'school_id',
    'uploaded_by_user_id',
    'original_filename',
    'storage_path',
    'status',
    'total_rows',
    'valid_rows',
    'error_rows',
    'imported_rows',
    'error_summary',
    'completed_at',
])]
class StudentImport extends Model
{
    /** @use HasFactory<StudentImportFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * @return array{status: StudentImportStatus::class, total_rows: 'integer', valid_rows: 'integer', error_rows: 'integer', imported_rows: 'integer', completed_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'status' => StudentImportStatus::class,
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'error_rows' => 'integer',
            'imported_rows' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /**
     * @return HasMany<StudentImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(StudentImportRow::class)->orderBy('row_number');
    }
}
