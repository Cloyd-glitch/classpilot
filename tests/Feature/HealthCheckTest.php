<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

it('renders the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('ClassPilot');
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
