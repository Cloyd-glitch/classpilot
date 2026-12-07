<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/health', function (): JsonResponse {
    try {
        DB::connection()->select('SELECT 1');

        return response()->json([
            'status' => 'ok',
            'database' => DB::getDefaultConnection(),
        ]);
    } catch (Throwable) {
        return response()->json([
            'status' => 'error',
            'database' => 'unreachable',
        ], 503);
    }
})->name('health');
