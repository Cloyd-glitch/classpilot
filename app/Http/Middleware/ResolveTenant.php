<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenantContext->clear();

        $subdomainSchool = $this->resolveSchoolFromSubdomain($request);

        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Your account is inactive.');
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated. Contact your school administrator.',
            ]);
        }

        if ($subdomainSchool !== null) {
            if (! $subdomainSchool->is_active) {
                abort(403, 'This school account is currently inactive.');
            }

            if ($user !== null && ($user->isSuperAdmin() || $user->school_id !== $subdomainSchool->id)) {
                abort(403, 'You do not have access to this school.');
            }

            $this->tenantContext->set($subdomainSchool);

            return $next($request);
        }

        if ($user !== null && ! $user->isSuperAdmin()) {
            $userSchool = School::query()->find($user->school_id);

            if ($userSchool === null || ! $userSchool->is_active) {
                abort(403, 'This school account is currently inactive.');
            }

            $this->tenantContext->set($userSchool);
        }

        return $next($request);
    }

    private function resolveSchoolFromSubdomain(Request $request): ?School
    {
        $host = Str::lower($request->getHost());
        $appDomain = Str::lower((string) config('app.domain', 'localhost'));

        if (
            $host === $appDomain
            || $host === 'www.'.$appDomain
            || $host === '127.0.0.1'
            || $host === '::1'
            || filter_var($host, FILTER_VALIDATE_IP) !== false
        ) {
            return null;
        }

        if (! Str::endsWith($host, '.'.$appDomain)) {
            return null;
        }

        $subdomain = Str::beforeLast($host, '.'.$appDomain);

        if ($subdomain === '' || str_contains($subdomain, '.') || in_array($subdomain, School::RESERVED_SLUGS, true)) {
            abort(404);
        }

        $school = School::query()->where('slug', $subdomain)->first();

        if ($school === null) {
            abort(404);
        }

        return $school;
    }
}
