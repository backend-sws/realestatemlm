<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AssociateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GenealogyController;
use App\Http\Controllers\Admin\LandingCmsController;
use App\Http\Controllers\Admin\SettingsController;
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

        Route::middleware('role:super_admin')->group(function (): void {
            Route::get('/landing-cms', [LandingCmsController::class, 'index'])->name('landing-cms.index');
            Route::post('/landing-cms/corridors', [LandingCmsController::class, 'storeCorridor'])->name('landing-cms.corridors.store');
            Route::patch('/landing-cms/corridors/{corridor}/toggle', [LandingCmsController::class, 'toggleCorridor'])->name('landing-cms.corridors.toggle');
            Route::post('/landing-cms/options', [LandingCmsController::class, 'storeFormOption'])->name('landing-cms.options.store');
            Route::patch('/landing-cms/options/{option}/toggle', [LandingCmsController::class, 'toggleFormOption'])->name('landing-cms.options.toggle');
            Route::put('/landing-cms/contents/{content}', [LandingCmsController::class, 'updateContent'])->name('landing-cms.contents.update');
            Route::post('/landing-cms/media', [LandingCmsController::class, 'storeMediaItem'])->name('landing-cms.media.store');
            Route::patch('/landing-cms/media/{item}/toggle', [LandingCmsController::class, 'toggleMediaItem'])->name('landing-cms.media.toggle');
            Route::patch('/landing-cms/inquiries/{inquiry}', [LandingCmsController::class, 'updateInquiry'])->name('landing-cms.inquiries.update');

            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings/policy', [SettingsController::class, 'updatePolicy'])->name('settings.policy.update');
            Route::put('/settings/slabs/{slab}', [SettingsController::class, 'updateRankSlab'])->name('settings.slabs.update');
            Route::post('/settings/publish-version', [SettingsController::class, 'publishVersion'])->name('settings.publish-version');

            Route::post('/genealogy/change-sponsor', [GenealogyController::class, 'changeSponsor'])->name('genealogy.change-sponsor');
        });

        Route::middleware('role:super_admin,sales_admin,finance_admin,auditor')->group(function (): void {
            Route::get('/associates', [AssociateController::class, 'index'])->name('associates.index');
            Route::post('/associates', [AssociateController::class, 'store'])->middleware('role:super_admin,sales_admin')->name('associates.store');
            Route::get('/associates/{associate}', [AssociateController::class, 'show'])->name('associates.show');
            Route::put('/associates/{associate}/kyc', [AssociateController::class, 'updateKyc'])->middleware('role:super_admin,finance_admin')->name('associates.kyc.update');

            Route::get('/genealogy', [GenealogyController::class, 'index'])->name('genealogy.index');
        });
    });

Route::prefix('associate')
    ->name('associate.')
    ->middleware(['auth', 'role:associate'])
    ->group(function (): void {
        Route::get('/dashboard', [AssociateDashboardController::class, 'index'])->name('dashboard');
    });
