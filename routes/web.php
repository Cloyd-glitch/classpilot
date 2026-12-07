<?php

use App\Http\Controllers\Admin\SchoolOverviewController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InvitationAcceptanceController;
use App\Http\Controllers\Auth\SchoolRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Tenancy\InvitationController;
use App\Http\Controllers\Tenancy\SchoolSettingsController;
use App\Http\Controllers\Tenancy\TeamController;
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

Route::middleware('guest')->group(function (): void {
    Route::get('/register-school', [SchoolRegistrationController::class, 'create'])->name('register-school.create');
    Route::post('/register-school', [SchoolRegistrationController::class, 'store'])
        ->middleware('throttle:register-school')
        ->name('register-school.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}', [InvitationAcceptanceController::class, 'store'])
    ->middleware('throttle:invitations-accept')
    ->name('invitations.accept');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::patch('/team/members/{member}', [TeamController::class, 'update'])->name('team.members.update');

    Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
    Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('invitations.resend');
    Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

    Route::get('/settings/school', [SchoolSettingsController::class, 'edit'])->name('settings.school.edit');
    Route::patch('/settings/school', [SchoolSettingsController::class, 'update'])->name('settings.school.update');
});

Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/schools', [SchoolOverviewController::class, 'index'])->name('schools.index');
    Route::patch('/schools/{school}/toggle', [SchoolOverviewController::class, 'toggleActive'])->name('schools.toggle');
});
