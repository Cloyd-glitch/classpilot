<?php

use App\Models\School;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

function fakeStripeApi(array $responses): void
{
    $http = Mockery::mock(ClientInterface::class);
    $http->shouldReceive('request')->andReturnUsing(
        function (string $method, string $absUrl) use ($responses): array {
            $key = strtoupper($method).' '.parse_url($absUrl, PHP_URL_PATH);

            return [json_encode($responses[$key] ?? ['error' => ['message' => 'Unexpected Stripe call: '.$key]]), 200, []];
        },
    );

    ApiRequestor::setHttpClient($http);
}

beforeEach(function (): void {
    config()->set('billing.price_id', 'price_test_123');
    config()->set('cashier.secret', 'sk_test_fake');
});

afterEach(function (): void {
    ApiRequestor::setHttpClient(null);
});

it('shows the billing page to the school admin', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/settings/billing')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('billing/Show')
            ->where('schoolName', $school->name)
            ->where('subscription', null));
});

it('forbids teachers from viewing or changing billing', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($teacher)->get('/settings/billing')->assertForbidden();
    $this->actingAs($teacher)->post('/settings/billing/checkout')->assertForbidden();
    $this->actingAs($teacher)->post('/settings/billing/portal')->assertForbidden();
});

it('warns school admins when no subscription plan is configured', function (): void {
    config()->set('billing.price_id', null);

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('billing.warning', false));
});

it('shows a billing warning to admins of unsubscribed schools', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('billing.warning', true));
});

it('does not warn teachers about the missing subscription', function (): void {
    $school = School::factory()->create();
    $teacher = User::factory()->forSchool($school)->teacher()->create();

    $this->actingAs($teacher)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('billing.warning', false));
});

it('hides the warning once the subscription is active', function (): void {
    $school = School::factory()->create(['stripe_id' => 'cus_test_1']);
    $school->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_test_1',
        'stripe_status' => 'active',
        'stripe_price' => 'price_test_123',
    ]);

    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('billing.warning', false));
});

it('redirects the admin to Stripe checkout for the configured plan', function (): void {
    fakeStripeApi([
        'POST /v1/customers' => ['id' => 'cus_test_1', 'object' => 'customer'],
        'POST /v1/checkout/sessions' => [
            'id' => 'cs_test_1',
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
        ],
    ]);

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $response = $this->actingAs($admin)->post('/settings/billing/checkout');

    $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

    expect($school->fresh()->stripe_id)->toBe('cus_test_1');
});

it('refuses checkout when no plan price is configured', function (): void {
    config()->set('billing.price_id', null);

    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)->post('/settings/billing/checkout')->assertStatus(503);
});

it('redirects subscribed schools to the Stripe billing portal', function (): void {
    fakeStripeApi([
        'POST /v1/billing_portal/sessions' => [
            'id' => 'bps_1',
            'object' => 'billing_portal.session',
            'url' => 'https://billing.stripe.com/session/test_123',
        ],
    ]);

    $school = School::factory()->create(['stripe_id' => 'cus_test_1']);
    $school->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_test_1',
        'stripe_status' => 'active',
        'stripe_price' => 'price_test_123',
    ]);

    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)
        ->post('/settings/billing/portal')
        ->assertRedirect('https://billing.stripe.com/session/test_123');
});

it('returns 404 for the billing portal before the school has a Stripe customer', function (): void {
    $school = School::factory()->create();
    $admin = User::factory()->forSchool($school)->schoolAdmin()->create();

    $this->actingAs($admin)->post('/settings/billing/portal')->assertNotFound();
});

it('syncs subscription status from Stripe webhooks', function (): void {
    config()->set('cashier.webhook.secret', 'whsec_test');

    $school = School::factory()->create(['stripe_id' => 'cus_test_1']);
    $subscription = $school->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_test_1',
        'stripe_status' => 'incomplete',
        'stripe_price' => 'price_test_123',
    ]);

    $payload = json_encode([
        'id' => 'evt_test_1',
        'object' => 'event',
        'type' => 'customer.subscription.updated',
        'data' => [
            'object' => [
                'id' => 'sub_test_1',
                'object' => 'subscription',
                'customer' => 'cus_test_1',
                'status' => 'active',
                'metadata' => ['type' => 'default'],
                'items' => [
                    'data' => [
                        ['id' => 'si_1', 'price' => ['id' => 'price_test_123', 'product' => 'prod_test_1'], 'quantity' => 1],
                    ],
                ],
            ],
        ],
    ]);

    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

    $this->call('POST', '/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], $payload)->assertOk();

    expect($subscription->fresh()->stripe_status)->toBe('active')
        ->and($school->fresh()->hasActiveSubscription())->toBeTrue();
});

it('rejects webhook calls with an invalid signature', function (): void {
    config()->set('cashier.webhook.secret', 'whsec_test');

    $this->call('POST', '/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't=1,v1=invalid',
    ], '{}')->assertForbidden();
});
