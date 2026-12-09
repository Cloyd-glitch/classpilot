<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\User;
use App\Services\Navigation\NavigationBuilder;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $school = app(TenantContext::class)->school();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                ],
            ],
            'school' => $school === null ? null : [
                'id' => $school->id,
                'name' => $school->name,
            ],
            'nav' => app(NavigationBuilder::class)->for($user, $school),
            'billing' => $this->billingProps($user, $school),
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ];
    }

    /**
     * @return array{warning: bool, url: ?string}
     */
    private function billingProps(?User $user, ?School $school): array
    {
        $warning = $user !== null
            && $school !== null
            && $user->isSchoolAdmin()
            && ! $school->hasActiveSubscription()
            && filled(config('billing.price_id'));

        return [
            'warning' => $warning,
            'url' => $warning ? route('billing.edit') : null,
        ];
    }
}
