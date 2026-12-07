<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isSuperAdmin()) {
            if ($request->routeIs('dashboard') && ! $request->expectsJson()) {
                return redirect()->route('admin.schools.index');
            }

            abort(403, 'Platform administrators must use the admin console.');
        }

        if (! $this->tenantContext->hasSchool()) {
            abort(403, 'A valid school context is required.');
        }

        return $next($request);
    }
}
