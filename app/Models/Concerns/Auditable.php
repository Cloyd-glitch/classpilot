<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            $model->writeAuditLog('created', null, $model->attributesToArray());
        });

        static::updated(function (Model $model): void {
            $dirty = Arr::except($model->getDirty(), ['updated_at']);

            if ($dirty === []) {
                return;
            }

            $old = [];
            foreach (array_keys($dirty) as $attribute) {
                $old[$attribute] = $model->getOriginal($attribute);
            }

            $model->writeAuditLog('updated', $old, $dirty);
        });

        static::deleted(function (Model $model): void {
            $model->writeAuditLog('deleted', $model->attributesToArray(), null);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                $model->writeAuditLog('restored', null, $model->attributesToArray());
            });
        }
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function writeAuditLog(string $event, ?array $oldValues, ?array $newValues): void
    {
        $schoolId = $this->getAttribute('school_id') ?? app(TenantContext::class)->id();

        if ($schoolId === null) {
            return;
        }

        $request = app()->bound('request') ? request() : null;

        AuditLog::query()->create([
            'school_id' => $schoolId,
            'actor_user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $this->getMorphClass(),
            'auditable_id' => $this->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'created_at' => now(),
        ]);
    }
}
