<?php

namespace App\Models\Scopes;

use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class SchoolScope implements Scope
{
    /**
     * Apply the current tenant filter, failing closed when no school is bound.
     *
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if ($context->hasSchool()) {
            $builder->where($model->qualifyColumn('school_id'), $context->id());

            return;
        }

        // Fail closed when no tenant context is active to prevent accidental cross-school data leaks.
        $builder->whereRaw('1 = 0');
    }
}
