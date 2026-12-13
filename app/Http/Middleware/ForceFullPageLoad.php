<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The app is mid-migration from Blade/Livewire to Inertia. Inertia visits
 * (Link, router.visit) to routes that still render Blade would receive a
 * non-Inertia response and fail silently, so we answer with a 409 +
 * X-Inertia-Location, which instructs the client to perform a full page
 * load instead. Add route names here as pages are converted to Inertia.
 */
class ForceFullPageLoad
{
    /** @var list<string> */
    private const INERTIA_ROUTES = [
        'dashboard',
        'inertia-check',
        'academics.index',
        'classes.index',
        'classes.show',
        'classes.attendance.index',
        'classes.gradebook.index',
        'reports.index',
        'calendar.index',
        'announcements.index',
        'portal.index',
        'students.index',
        'students.show',
        'students.imports.index',
        'classes.quizzes.index',
        'quizzes.show',
        'classes.essay-review.create',
        'classes.essay-review.result',
        'billing.edit',
        'admin.schools.index',
        'audit-logs.index',
        'team.index',
        'settings.school.edit',
        'home',
        'site.pricing',
        'site.features',
        'site.faq',
        'site.contact',
        'site.terms',
        'site.privacy',
        'login',
        'login.store',
        'logout',
        'register-school.create',
        'register-school.store',
        'password.request',
        'password.email',
        'password.reset',
        'password.update',
        'invitations.show',
        'invitations.accept',
        'verification.notice',
        'verification.verify',
        'verification.send',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if ($request->isMethod('GET')
            && $request->hasHeader('X-Inertia')
            && ! in_array($routeName, self::INERTIA_ROUTES, true)) {
            return response('', 409, [
                'X-Inertia-Location' => $request->fullUrl(),
            ]);
        }

        return $next($request);
    }
}
