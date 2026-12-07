<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Associate\DashboardController as AssociateDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/inquiry', [LandingController::class, 'submitInquiry'])->name('landing.inquiry');
Route::get('/privacy-policy', [LandingController::class, 'privacy'])->name('policy.privacy');
Route::get('/terms-of-service', [LandingController::class, 'terms'])->name('policy.terms');
Route::get('/refund-policy', [LandingController::class, 'refund'])->name('policy.refund');
Route::get('/rera-compliance', [LandingController::class, 'rera'])->name('policy.rera');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin,sales_admin,project_manager,finance_admin,auditor'])
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    });

Route::prefix('associate')
    ->name('associate.')
    ->middleware(['auth', 'role:associate'])
    ->group(function (): void {
        Route::get('/dashboard', [AssociateDashboardController::class, 'index'])->name('dashboard');
    });
