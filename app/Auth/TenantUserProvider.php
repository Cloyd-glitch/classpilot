<?php

namespace App\Auth;

use App\Models\Scopes\SchoolScope;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class TenantUserProvider extends EloquentUserProvider
{
    /**
     * Bypass SchoolScope solely for authentication/session user lookups so login and
     * session hydration work before tenant middleware resolves the request school.
     *
     * @template TModel of Model
     *
     * @param  TModel|null  $model
     * @return Builder<TModel>
     */
    protected function newModelQuery($model = null): Builder
    {
        return parent::newModelQuery($model)->withoutGlobalScope(SchoolScope::class);
    }
}
