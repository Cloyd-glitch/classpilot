<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model): void {
            if (! $model->shouldAutoAssignSchoolId() || $model->getAttribute('school_id') !== null) {
                return;
            }

            $context = app(TenantContext::class);

            if ($context->hasSchool()) {
                $model->setAttribute('school_id', $context->id());
            }
        });
    }

    public function shouldAutoAssignSchoolId(): bool
    {
        return true;
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
