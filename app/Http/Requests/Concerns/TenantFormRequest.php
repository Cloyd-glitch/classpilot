<?php

namespace App\Http\Requests\Concerns;

use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

abstract class TenantFormRequest extends FormRequest
{
    protected function schoolId(): ?int
    {
        return app(TenantContext::class)->id();
    }

    protected function existsInSchool(string $table, string $column = 'id', bool $softDeletes = true): Exists
    {
        $rule = Rule::exists($table, $column)->where('school_id', $this->schoolId());

        return $softDeletes ? $rule->whereNull('deleted_at') : $rule;
    }

    protected function uniqueInSchool(string $table, string $column, bool $softDeletes = true): Unique
    {
        $rule = Rule::unique($table, $column)->where('school_id', $this->schoolId());

        return $softDeletes ? $rule->whereNull('deleted_at') : $rule;
    }
}
