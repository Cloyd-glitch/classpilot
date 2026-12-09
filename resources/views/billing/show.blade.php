<x-layouts.app title="Billing">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
        <div class="rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">Billing</h1>
            <p class="mt-1 text-sm text-[var(--cp-text-muted)]">
                Manage the subscription for {{ $school->name }}.
            </p>

            @php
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
                $statusLabel = $status !== null ? ($statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status))) : 'No subscription';
                $statusTone = match ($status) {
                    'active', 'trialing' => 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-text)]',
                    'past_due', 'unpaid', 'incomplete' => 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-text)]',
                    default => 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)]',
                };
            @endphp

            <div class="mt-6 flex items-center justify-between gap-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-[var(--cp-text)]">{{ $planName }}</p>
                    <p class="text-xs text-[var(--cp-text-muted)]">
                        @if ($subscription?->trial_ends_at)
                            Trial ends {{ $subscription->trial_ends_at->toDayDateTimeString() }}
                        @elseif ($subscription?->ends_at)
                            Ends {{ $subscription->ends_at->toDayDateTimeString() }}
                        @elseif ($subscription !== null)
                            Renews automatically via Stripe
                        @else
                            Not subscribed yet
                        @endif
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border {{ $statusTone }}">
                    {{ $statusLabel }}
                </span>
            </div>

            @if (session('billing'))
                <p class="mt-4 text-sm text-[var(--cp-text-muted)]">{{ session('billing') }}</p>
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if ($subscription === null)
                    @if ($priceId && $billingConfigured)
                        <form method="POST" action="{{ route('billing.checkout') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                                Subscribe with Stripe
                            </button>
                        </form>
                    @else
                        <p class="text-sm text-[var(--cp-text-muted)]">Online billing is not configured yet. Contact support to activate your plan.</p>
                    @endif
                @else
                    @if ($school->hasStripeId())
                        <form method="POST" action="{{ route('billing.portal') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                                Manage billing on Stripe
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        @php $invoices = $school->invoices(); @endphp
        @if ($invoices->isNotEmpty())
            <div class="mt-6 rounded-[var(--cp-radius-lg)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-6 sm:p-8">
                <h2 class="text-lg font-semibold tracking-tight text-[var(--cp-text)]">Invoices</h2>
                <ul class="mt-4 divide-y divide-[var(--cp-border)]">
                    @foreach ($invoices->take(10) as $invoice)
                        <li class="py-3 flex items-center justify-between gap-4 text-sm">
                            <span class="text-[var(--cp-text)]">{{ $invoice->date()->toFormattedDateString() }}</span>
                            <span class="text-[var(--cp-text-muted)]">{{ $invoice->total() }}</span>
                            <a href="{{ $invoice->hosted_invoice_url ?? $invoice->invoice_pdf ?? '#' }}" class="text-[var(--cp-primary)] hover:underline" @if (! ($invoice->hosted_invoice_url ?? $invoice->invoice_pdf)) aria-disabled="true" @endif>
                                View
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-layouts.app>
