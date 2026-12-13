<?php

namespace App\Models;

use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Models\Concerns\BelongsToSchool;
use App\Models\Scopes\SchoolScope;
use Database\Factories\ReportExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'school_id',
    'requested_by_user_id',
    'type',
    'status',
    'title',
    'term_id',
    'section_id',
    'school_class_id',
    'student_id',
    'date_from',
    'date_to',
    'disk',
    'storage_path',
    'filename',
    'file_size',
    'error_message',
    'completed_at',
])]
class ReportExport extends Model
{
    /** @use HasFactory<ReportExportFactory> */
    use BelongsToSchool, HasFactory, Prunable;

    protected static function booted(): void
    {
        static::deleting(function (ReportExport $reportExport): void {
            $reportExport->deleteStoredFile();
        });
    }

    /**
     * @return array{type: ReportType::class, status: ReportExportStatus::class, date_from: 'date', date_to: 'date', file_size: 'integer', completed_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportExportStatus::class,
            'date_from' => 'date',
            'date_to' => 'date',
            'file_size' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Expired exports across every school, removed daily by `model:prune`.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('created_at', '<=', now()->subDays((int) config('reports.retention_days')));
    }

    public function isDownloadable(): bool
    {
        return $this->status === ReportExportStatus::Completed && $this->storage_path !== null;
    }

    public function deleteStoredFile(): void
    {
        if ($this->storage_path !== null && $this->disk !== null) {
            Storage::disk($this->disk)->delete($this->storage_path);
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
