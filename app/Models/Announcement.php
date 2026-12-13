<?php

namespace App\Models;

use App\Enums\AnnouncementAudience;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'school_id',
    'author_user_id',
    'section_id',
    'school_class_id',
    'title',
    'body',
    'audience',
    'is_pinned',
    'published_at',
    'email_dispatched_at',
    'email_recipients_count',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use Auditable, BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @return array{audience: AnnouncementAudience::class, is_pinned: 'boolean', published_at: 'datetime', email_dispatched_at: 'datetime', email_recipients_count: 'integer'}
     */
    protected function casts(): array
    {
        return [
            'audience' => AnnouncementAudience::class,
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'email_dispatched_at' => 'datetime',
            'email_recipients_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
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
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function audienceSummary(): string
    {
        return match ($this->audience) {
            AnnouncementAudience::Section => $this->section !== null
                ? 'Section: '.$this->section->name
                : $this->audience->label(),
            AnnouncementAudience::SchoolClass => $this->schoolClass !== null
                ? 'Class: '.$this->schoolClass->subject->name
                : $this->audience->label(),
            default => $this->audience->label(),
        };
    }
}
