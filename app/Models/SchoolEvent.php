<?php

namespace App\Models;

use App\Enums\EventCategory;
use App\Enums\RecurrenceFrequency;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\SchoolEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property EventCategory $category
 */
#[Fillable([
    'school_id',
    'created_by_user_id',
    'school_year_id',
    'section_id',
    'school_class_id',
    'title',
    'description',
    'location',
    'category',
    'starts_at',
    'ends_at',
    'is_all_day',
    'recurrence_frequency',
    'recurrence_interval',
    'recurrence_until',
    'recurrence_count',
    'send_reminder_email',
    'reminder_minutes_before',
])]
class SchoolEvent extends Model
{
    /** @use HasFactory<SchoolEventFactory> */
    use Auditable, BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
            'recurrence_frequency' => RecurrenceFrequency::class,
            'recurrence_interval' => 'integer',
            'recurrence_until' => 'date',
            'recurrence_count' => 'integer',
            'send_reminder_email' => 'boolean',
            'reminder_minutes_before' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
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
     * @return HasMany<EventReminderDispatch, $this>
     */
    public function reminderDispatches(): HasMany
    {
        return $this->hasMany(EventReminderDispatch::class);
    }

    public function scopeLabel(): string
    {
        if ($this->school_class_id !== null && $this->schoolClass !== null) {
            return 'Class: '.$this->schoolClass->subject->name;
        }

        if ($this->section_id !== null && $this->section !== null) {
            return 'Section: '.$this->section->name;
        }

        return 'All School';
    }

    public function recurrenceSummary(): string
    {
        if ($this->recurrence_frequency === RecurrenceFrequency::None) {
            return $this->recurrence_frequency->label();
        }

        $unit = match ($this->recurrence_frequency) {
            RecurrenceFrequency::Daily => 'day',
            RecurrenceFrequency::Weekly => 'week',
            RecurrenceFrequency::Monthly => 'month',
            default => 'interval',
        };

        $interval = max(1, (int) $this->recurrence_interval);
        $base = $interval === 1 ? "Every {$unit}" : "Every {$interval} {$unit}s";

        if ($this->recurrence_until !== null) {
            return "{$base} until ".$this->recurrence_until->toFormattedDateString();
        }

        if ($this->recurrence_count !== null) {
            return "{$base} ({$this->recurrence_count} times)";
        }

        return $base;
    }
}
