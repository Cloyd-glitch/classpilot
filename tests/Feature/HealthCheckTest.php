<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('welcome/Index'));
});

it('connects to postgres and reports healthy status', function () {
    expect(DB::getDefaultConnection())->toBe('pgsql');

    $this->getJson('/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'database' => 'pgsql',
        ]);
});

it('pings redis successfully', function () {
    $response = Redis::connection()->ping();

    expect((string) $response)->toBe('PONG');
});
