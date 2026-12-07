<?php

namespace App\Services;

use App\Models\School;

final class TenantContext
{
    private ?School $school = null;

    private bool $bypassed = false;

    public function set(?School $school): void
    {
        $this->school = $school;
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function hasSchool(): bool
    {
        return $this->school !== null;
    }

    public function clear(): void
    {
        $this->school = null;
        $this->bypassed = false;
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    public function setBypassed(bool $bypassed): void
    {
        $this->bypassed = $bypassed;
    }

    /**
     * Execute a callback within a specific school's tenant scope, restoring prior state afterward.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runForSchool(School $school, callable $callback): mixed
    {
        $previousSchool = $this->school;
        $previousBypassed = $this->bypassed;

        $this->school = $school;
        $this->bypassed = false;

        try {
            return $callback();
        } finally {
            $this->school = $previousSchool;
            $this->bypassed = $previousBypassed;
        }
    }

    /**
     * Execute a callback with tenant scoping explicitly bypassed, restoring prior state afterward.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withoutTenancy(callable $callback): mixed
    {
        $previousSchool = $this->school;
        $previousBypassed = $this->bypassed;

        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->school = $previousSchool;
            $this->bypassed = $previousBypassed;
        }
    }
}
