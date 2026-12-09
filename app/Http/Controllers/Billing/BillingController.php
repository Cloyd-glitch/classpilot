<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Laravel\Cashier\Checkout;

class BillingController extends Controller
{
    public function edit(TenantContext $tenantContext): View
    {
        $school = $tenantContext->school();
        abort_unless($school !== null, 404);
        Gate::authorize('manageBilling', $school);

        return view('billing.show', [
            'school' => $school,
            'subscription' => $school->subscription('default'),
            'priceId' => config('billing.price_id'),
            'planName' => config('billing.plan_name'),
            'billingConfigured' => filled(config('cashier.secret')),
        ]);
    }

    public function checkout(TenantContext $tenantContext): Checkout
    {
        $school = $tenantContext->school();
        abort_unless($school !== null, 404);
        Gate::authorize('manageBilling', $school);

        $priceId = config('billing.price_id');
        abort_unless(filled($priceId), 503, 'No subscription plan is configured.');

        return $school->newSubscription('default', $priceId)->checkout([
            'success_url' => route('billing.edit').'?checkout=success',
            'cancel_url' => route('billing.edit').'?checkout=cancelled',
            'metadata' => ['school_id' => $school->id],
        ]);
    }

    public function portal(TenantContext $tenantContext): RedirectResponse
    {
        $school = $tenantContext->school();
        abort_unless($school !== null, 404);
        Gate::authorize('manageBilling', $school);

        abort_unless($school->hasStripeId(), 404);

        return $school->redirectToBillingPortal(route('billing.edit'));
    }
}
