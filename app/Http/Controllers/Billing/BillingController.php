<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Checkout;
use Laravel\Cashier\Invoice;

class BillingController extends Controller
{
    public function edit(Request $request, TenantContext $tenantContext): Response
    {
        $school = $tenantContext->school();
        abort_unless($school !== null, 404);
        Gate::authorize('manageBilling', $school);

        $subscription = $school->subscription('default');
        $status = $subscription?->stripe_status;

        $statusLabels = [
            'active' => 'Active',
            'trialing' => 'Trial',
            'past_due' => 'Past due',
            'canceled' => 'Canceled',
            'incomplete' => 'Incomplete',
            'incomplete_expired' => 'Expired',
            'unpaid' => 'Unpaid',
            'paused' => 'Paused',
        ];

        return Inertia::render('billing/Show', [
            'schoolName' => $school->name,
            'planName' => config('billing.plan_name'),
            'canCheckout' => $subscription === null
                && filled(config('billing.price_id'))
                && filled(config('cashier.secret')),
            'subscription' => $subscription === null ? null : [
                'statusLabel' => $status !== null
                    ? ($statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)))
                    : 'No subscription',
                'statusTone' => in_array($status, ['active', 'trialing'], true) ? 'success'
                    : (in_array($status, ['past_due', 'unpaid', 'incomplete'], true) ? 'danger' : 'muted'),
                'detail' => $subscription->trial_ends_at !== null
                    ? 'Trial ends '.$subscription->trial_ends_at->toDayDateTimeString()
                    : ($subscription->ends_at !== null
                        ? 'Ends '.$subscription->ends_at->toDayDateTimeString()
                        : 'Renews automatically via Stripe'),
            ],
            'hasStripeCustomer' => $school->hasStripeId(),
            'billingMessage' => $request->session()->get('billing'),
            'invoices' => $school->invoices()
                ->take(10)
                ->map(function (Invoice $invoice): array {
                    $stripeInvoice = $invoice->asStripeInvoice();

                    return [
                        'date' => $invoice->date()->toFormattedDateString(),
                        'total' => $invoice->total(),
                        'url' => $stripeInvoice->hosted_invoice_url ?? $stripeInvoice->invoice_pdf,
                    ];
                })->values()->all(),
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
