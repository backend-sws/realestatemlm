<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AccountsController;
use App\Http\Controllers\Admin\AdvanceManagementController;
use App\Http\Controllers\Admin\AssociateController;
use App\Http\Controllers\Admin\AssociateManagementController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BrokerageController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CustomerManagementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EngagementController;
use App\Http\Controllers\Admin\FlexiBookingController;
use App\Http\Controllers\Admin\GenealogyController;
use App\Http\Controllers\Admin\LandingCmsController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LeadManagementController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\PlotManagementController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RolesPermissionsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Associate\DashboardController as AssociateDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/about', [LandingController::class, 'about'])->name('public.about');
Route::get('/projects', [LandingController::class, 'projects'])->name('public.projects');
Route::get('/projects/{project}', [LandingController::class, 'projectShow'])->whereNumber('project')->name('public.projects.show');
Route::get('/gallery', [LandingController::class, 'gallery'])->name('public.gallery');
Route::get('/faqs', [LandingController::class, 'faq'])->name('public.faq');
Route::get('/contact', [LandingController::class, 'contact'])->name('public.contact');
Route::get('/cms-asset/{filename}', [LandingController::class, 'cmsAsset'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('cms.asset');
Route::get('/brand-asset/{type}', [LandingController::class, 'brandAsset'])
    ->whereIn('type', ['logo', 'favicon'])
    ->name('brand.asset');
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

    Route::get('/customer/register', [AuthController::class, 'showCustomerRegister'])->name('customer.register');
    Route::post('/customer/register', [AuthController::class, 'registerCustomer'])->name('customer.register.submit');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::post('/impersonation/stop', [UserController::class, 'stopImpersonation'])
    ->middleware('auth')
    ->name('impersonation.stop');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin,sales_admin,project_manager,finance_admin,auditor', 'admin.idle'])
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/change-password', [AdminDashboardController::class, 'showChangePassword'])->name('change-password');
        Route::put('/change-password', [AdminDashboardController::class, 'updateChangePassword'])->name('change-password.update');

        Route::middleware('permission:module.cms')->group(function (): void {
            Route::get('/landing-cms', [LandingCmsController::class, 'index'])->name('landing-cms.index');
            Route::post('/landing-cms/corridors', [LandingCmsController::class, 'storeCorridor'])->middleware('permission:btn.create')->name('landing-cms.corridors.store');
            Route::put('/landing-cms/corridors/{corridor}', [LandingCmsController::class, 'updateCorridor'])->middleware('permission:btn.edit')->name('landing-cms.corridors.update');
            Route::patch('/landing-cms/corridors/{corridor}/toggle', [LandingCmsController::class, 'toggleCorridor'])->middleware('permission:btn.edit')->name('landing-cms.corridors.toggle');
            Route::post('/landing-cms/options', [LandingCmsController::class, 'storeFormOption'])->middleware('permission:btn.create')->name('landing-cms.options.store');
            Route::put('/landing-cms/options/{option}', [LandingCmsController::class, 'updateFormOption'])->middleware('permission:btn.edit')->name('landing-cms.options.update');
            Route::patch('/landing-cms/options/{option}/toggle', [LandingCmsController::class, 'toggleFormOption'])->middleware('permission:btn.edit')->name('landing-cms.options.toggle');
            Route::put('/landing-cms/contents/{content}', [LandingCmsController::class, 'updateContent'])->middleware('permission:btn.edit')->name('landing-cms.contents.update');
            Route::post('/landing-cms/media', [LandingCmsController::class, 'storeMediaItem'])->middleware('permission:btn.create')->name('landing-cms.media.store');
            Route::put('/landing-cms/media/{item}', [LandingCmsController::class, 'updateMediaItem'])->middleware('permission:btn.edit')->name('landing-cms.media.update');
            Route::patch('/landing-cms/media/{item}/toggle', [LandingCmsController::class, 'toggleMediaItem'])->middleware('permission:btn.edit')->name('landing-cms.media.toggle');
            Route::delete('/landing-cms/media/{item}', [LandingCmsController::class, 'destroyMediaItem'])->middleware('permission:btn.delete')->name('landing-cms.media.destroy');
            Route::patch('/landing-cms/inquiries/{inquiry}', [LandingCmsController::class, 'updateInquiry'])->middleware('permission:btn.edit')->name('landing-cms.inquiries.update');
            Route::put('/landing-cms/branding', [LandingCmsController::class, 'updateBranding'])->middleware('permission:btn.edit')->name('landing-cms.branding.update');
        });

        Route::middleware('permission:module.settings')->group(function (): void {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings/policy', [SettingsController::class, 'updatePolicy'])->middleware('permission:btn.edit')->name('settings.policy.update');
            Route::put('/settings/id-formats', [SettingsController::class, 'updateIdFormats'])->middleware('permission:btn.edit')->name('settings.id-formats.update');
            Route::put('/settings/theme', [SettingsController::class, 'updateTheme'])->middleware('permission:btn.edit')->name('settings.theme.update');
            Route::put('/settings/bank-accounts', [SettingsController::class, 'updateBankAccounts'])->middleware('permission:btn.edit')->name('settings.bank-accounts.update');
            Route::put('/settings/slabs/{slab}', [SettingsController::class, 'updateRankSlab'])->middleware('permission:btn.edit')->name('settings.slabs.update');
            Route::post('/settings/publish-version', [SettingsController::class, 'publishVersion'])->middleware('permission:btn.edit')->name('settings.publish-version');
        });

        Route::middleware('role:super_admin')->group(function (): void {
            Route::get('/roles-permissions', [RolesPermissionsController::class, 'index'])->name('roles-permissions.index');
            Route::put('/roles-permissions', [RolesPermissionsController::class, 'update'])->name('roles-permissions.update');
            Route::post('/roles-permissions/reset', [RolesPermissionsController::class, 'reset'])->name('roles-permissions.reset');
            Route::put('/roles-permissions/user-override', [RolesPermissionsController::class, 'storeUserOverride'])->name('roles-permissions.user-override');
            Route::delete('/roles-permissions/user-override/{override}', [RolesPermissionsController::class, 'destroyUserOverride'])->name('roles-permissions.user-override.destroy');
        });

        Route::middleware('permission:module.users')->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->middleware('permission:btn.create')->name('users.store');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
            Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:btn.edit')->name('users.update');
            Route::post('/users/{user}/impersonate', [UserController::class, 'impersonate'])->middleware('permission:btn.impersonate')->name('users.impersonate');
        });

        Route::post('/genealogy/change-sponsor', [GenealogyController::class, 'changeSponsor'])
            ->middleware(['permission:module.associates', 'permission:btn.edit'])
            ->name('genealogy.change-sponsor');

        Route::middleware('permission:module.associates')->group(function (): void {
            Route::get('/associates', [AssociateController::class, 'index'])->name('associates.index');
            Route::get('/associates/create', [AssociateManagementController::class, 'create'])->middleware('permission:btn.create')->name('associates.create');
            Route::get('/associates/kyc-report', [AssociateManagementController::class, 'kycReport'])->name('associates.kyc-report');
            Route::get('/associates/direct-downline', [AssociateManagementController::class, 'directDownlineReport'])->name('associates.direct-downline');
            Route::get('/associates/downline-report', [AssociateManagementController::class, 'downlineReport'])->name('associates.downline-report');
            Route::get('/associates/login-report', [AssociateManagementController::class, 'loginReport'])->name('associates.login-report');
            Route::get('/associates/business-report', [AssociateManagementController::class, 'businessReport'])->name('associates.business-report');

            // Advance Management
            Route::middleware('permission:module.advance')->group(function (): void {
                Route::get('/advance/payment', [AdvanceManagementController::class, 'payment'])->name('advance.payment');
                Route::post('/advance/payment', [AdvanceManagementController::class, 'storePayment'])->middleware('permission:btn.create')->name('advance.payment.store');
                Route::get('/advance/repayment', [AdvanceManagementController::class, 'repayment'])->name('advance.repayment');
                Route::post('/advance/repayment', [AdvanceManagementController::class, 'storeRepayment'])->middleware('permission:btn.create')->name('advance.repayment.store');
                Route::get('/advance/ledger', [AdvanceManagementController::class, 'ledger'])->name('advance.ledger');
            });
            Route::get('/associates/edit-rank', [AssociateManagementController::class, 'editRankForm'])->middleware('permission:btn.edit')->name('associates.edit-rank');
            Route::put('/associates/edit-rank', [AssociateManagementController::class, 'updateRank'])->middleware('permission:btn.edit')->name('associates.edit-rank.update');
            Route::patch('/associates/{associate}/kyc-decision', [AssociateManagementController::class, 'quickKycDecision'])->middleware('permission:btn.approve')->name('associates.kyc-decision');

            Route::post('/associates', [AssociateController::class, 'store'])->middleware('permission:btn.create')->name('associates.store');
            Route::patch('/associates/toggle-legacy-fields', [AssociateController::class, 'toggleLegacyFields'])->middleware('role:super_admin')->name('associates.toggle-legacy-fields');
            Route::put('/associates/{associate}', [AssociateController::class, 'update'])->middleware('permission:btn.edit')->name('associates.update');
            Route::delete('/associates/{associate}', [AssociateController::class, 'destroy'])->middleware('permission:btn.delete')->name('associates.destroy');
            Route::put('/associates/{associate}/password', [AssociateController::class, 'updatePassword'])->middleware('permission:btn.edit')->name('associates.password.update');
            Route::get('/associates/{associate}', [AssociateController::class, 'show'])->name('associates.show');
            Route::put('/associates/{associate}/kyc', [AssociateController::class, 'updateKyc'])->middleware('permission:btn.approve')->name('associates.kyc.update');

            Route::get('/genealogy', [GenealogyController::class, 'index'])->name('genealogy.index');
        });

        // Phase 2: Project Manager + Super Admin (Auditor read-only for index/show)
        Route::middleware('role:super_admin,project_manager,auditor')->group(function (): void {
            Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        });

        Route::middleware('role:super_admin,project_manager')->group(function (): void {
            Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
            Route::post('/projects/{project}/documents', [ProjectController::class, 'uploadDocument'])->name('projects.documents.store');
            Route::patch('/projects/{project}/toggle-featured', [ProjectController::class, 'toggleFeatured'])->name('projects.toggle-featured');
            Route::post('/projects/{project}/parcels', [ProjectController::class, 'storeParcel'])->name('projects.parcels.store');
            Route::post('/parcels/{parcel}/subdivide', [ProjectController::class, 'subdivideParcel'])->name('parcels.subdivide');
            Route::post('/projects/{project}/plots', [ProjectController::class, 'storePlot'])->name('projects.plots.store');
            Route::put('/plots/{plot}', [ProjectController::class, 'updatePlot'])->name('plots.update');
            Route::delete('/plots/{plot}', [ProjectController::class, 'destroyPlot'])->middleware('permission:btn.delete')->name('plots.destroy');
            Route::post('/plots/{plot}/split', [ProjectController::class, 'splitPlot'])->name('plots.split');
            Route::put('/plots/{plot}/price', [ProjectController::class, 'updatePlotPrice'])->name('plots.price.update');
            Route::patch('/plots/{plot}/status', [ProjectController::class, 'changePlotStatus'])->name('plots.status.update');
        });

        Route::post('/plots/{plot}/hold', [ProjectController::class, 'holdPlot'])
            ->middleware('role:super_admin,project_manager,sales_admin')
            ->name('plots.hold');

        // Plot Management Workflow (PLC -> Project -> Block -> Plot -> Report -> Hold -> Layout -> Availability)
        Route::prefix('plot-management')->name('plot-management.')->group(function (): void {
            Route::middleware('role:super_admin,project_manager,sales_admin,auditor')->group(function (): void {
                Route::get('/report', [PlotManagementController::class, 'plotReport'])->name('report');
                Route::get('/hold-report', [PlotManagementController::class, 'plotHoldReport'])->name('hold-report');
                Route::get('/availability', [PlotManagementController::class, 'plotAvailability'])->name('availability');
            });

            Route::middleware('role:super_admin,project_manager,sales_admin')->group(function (): void {
                Route::get('/hold', [PlotManagementController::class, 'plotHoldForm'])->name('hold');
                Route::post('/hold', [PlotManagementController::class, 'storePlotHold'])->name('hold.store');
                Route::patch('/hold/{plotHold}/release', [PlotManagementController::class, 'releaseHold'])->name('hold.release');
            });

            Route::middleware('role:super_admin,project_manager')->group(function (): void {
                Route::get('/plc', [PlotManagementController::class, 'plcIndex'])->name('plc');
                Route::post('/plc', [PlotManagementController::class, 'storePlc'])->name('plc.store');
                Route::put('/plc/{plc}', [PlotManagementController::class, 'updatePlc'])->name('plc.update');
                Route::delete('/plc/{plc}', [PlotManagementController::class, 'destroyPlc'])->name('plc.destroy');

                Route::get('/projects', [PlotManagementController::class, 'projectsIndex'])->name('projects');
                Route::post('/projects', [PlotManagementController::class, 'storeProject'])->name('projects.store');
                Route::put('/projects/{project}', [PlotManagementController::class, 'updateProject'])->name('projects.update');

                Route::get('/blocks', [PlotManagementController::class, 'blocksIndex'])->name('blocks');
                Route::post('/blocks', [PlotManagementController::class, 'storeBlock'])->name('blocks.store');
                Route::put('/blocks/{block}', [PlotManagementController::class, 'updateBlock'])->name('blocks.update');
                Route::delete('/blocks/{block}', [PlotManagementController::class, 'destroyBlock'])->name('blocks.destroy');

                Route::get('/add-plot', [PlotManagementController::class, 'plotsCreate'])->name('plots.create');
                Route::post('/add-plot', [PlotManagementController::class, 'storePlots'])->name('plots.store');
                Route::put('/plots/{plot}/quick-update', [PlotManagementController::class, 'updatePlotQuick'])->name('plots.quick-update');

                Route::get('/layout', [PlotManagementController::class, 'projectLayoutIndex'])->name('layout');
                Route::post('/layout', [PlotManagementController::class, 'storeProjectLayout'])->name('layout.store');
            });
        });

        // Leads, Customers & Bookings (Dynamic Role/Permission Controlled)
        Route::middleware('permission:module.leads')->group(function (): void {
            Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
            Route::get('/leads/categories', [LeadManagementController::class, 'categories'])->name('leads.categories');
            Route::get('/leads/sources', [LeadManagementController::class, 'sources'])->name('leads.sources');
            Route::get('/leads/create', [LeadManagementController::class, 'create'])->middleware('permission:btn.create')->name('leads.create');
            Route::get('/leads/report', [LeadManagementController::class, 'report'])->name('leads.report');
            Route::get('/leads/follow-ups', [LeadManagementController::class, 'followUps'])->name('leads.follow-ups');
            Route::post('/leads', [LeadController::class, 'store'])->middleware('permission:btn.create')->name('leads.store');
            Route::post('/leads/categories', [LeadManagementController::class, 'storeCategory'])->middleware('permission:btn.create')->name('leads.categories.store');
            Route::put('/leads/categories/{category}', [LeadManagementController::class, 'updateCategory'])->middleware('permission:btn.edit')->name('leads.categories.update');
            Route::post('/leads/sources', [LeadManagementController::class, 'storeSource'])->middleware('permission:btn.create')->name('leads.sources.store');
            Route::put('/leads/sources/{source}', [LeadManagementController::class, 'updateSource'])->middleware('permission:btn.edit')->name('leads.sources.update');
            Route::post('/leads/create', [LeadManagementController::class, 'store'])->middleware('permission:btn.create')->name('leads.create.store');
            Route::put('/leads/{lead}/manage', [LeadManagementController::class, 'updateLeadRow'])->middleware('permission:btn.edit')->name('leads.manage.update');
            Route::post('/leads/{lead}/follow-up', [LeadManagementController::class, 'storeFollowUp'])->middleware('permission:btn.create')->name('leads.follow-up.store');
            Route::put('/leads/{lead}', [LeadController::class, 'update'])->middleware('permission:btn.edit')->name('leads.update');
            Route::patch('/leads/{lead}/resolve-duplicate', [LeadController::class, 'resolveDuplicate'])->middleware('permission:btn.edit')->name('leads.resolve-duplicate');
            Route::post('/inquiries/{inquiry}/convert', [LeadController::class, 'convertInquiry'])->middleware('permission:btn.create')->name('inquiries.convert');
            Route::post('/site-visits', [LeadController::class, 'scheduleVisit'])->middleware('permission:btn.create')->name('site-visits.store');
            Route::patch('/site-visits/{visit}', [LeadController::class, 'updateVisit'])->middleware('permission:btn.edit')->name('site-visits.update');
        });

        Route::middleware('permission:module.customers')->group(function (): void {
            Route::get('/customers', [CustomerManagementController::class, 'index'])->name('customers.index');
            Route::get('/customers/login-report', [CustomerManagementController::class, 'loginReport'])->name('customers.login-report');
            Route::get('/customers/create', [CustomerManagementController::class, 'create'])->middleware('permission:btn.create')->name('customers.create');
            Route::post('/customers', [CustomerManagementController::class, 'store'])->middleware('permission:btn.create')->name('customers.store');
            Route::get('/customers/{customer}', [CustomerManagementController::class, 'show'])->whereNumber('customer')->name('customers.show');
            Route::patch('/customers/{customer}/toggle-status', [CustomerManagementController::class, 'toggleStatus'])->whereNumber('customer')->middleware('permission:btn.edit')->name('customers.toggle-status');
            Route::patch('/customers/{customer}/toggle-profile-lock', [CustomerManagementController::class, 'toggleProfileLock'])->whereNumber('customer')->middleware('permission:btn.approve')->name('customers.toggle-profile-lock');
        });

        Route::middleware('permission:module.bookings')->group(function (): void {
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/report', [FlexiBookingController::class, 'report'])->name('bookings.report');
            Route::get('/bookings/ledger', [FlexiBookingController::class, 'ledger'])->name('bookings.ledger');
            Route::get('/bookings/{booking}/receipt/{payment?}', [FlexiBookingController::class, 'receipt'])->name('bookings.receipt');
            Route::get('/bookings/new', [FlexiBookingController::class, 'create'])->middleware('permission:btn.create')->name('bookings.new');
            Route::post('/bookings/new', [FlexiBookingController::class, 'store'])->middleware('permission:btn.create')->name('bookings.new.store');
            Route::get('/bookings/{booking}/edit', [FlexiBookingController::class, 'edit'])->middleware('permission:btn.edit')->name('bookings.edit');
            Route::put('/bookings/{booking}/edit', [FlexiBookingController::class, 'update'])->middleware('permission:btn.edit')->name('bookings.edit.update');
            Route::get('/bookings/reverse', [FlexiBookingController::class, 'reverseForm'])->middleware('permission:btn.reverse')->name('bookings.reverse');
            Route::post('/bookings/reverse', [FlexiBookingController::class, 'reverseStore'])->middleware('permission:btn.reverse')->name('bookings.reverse.store');
            Route::post('/bookings', [BookingController::class, 'store'])->middleware('permission:btn.create')->name('bookings.store');
            Route::put('/bookings/{booking}', [BookingController::class, 'update'])->middleware('permission:btn.edit')->name('bookings.update');
            Route::patch('/bookings/{booking}/verify', [BookingController::class, 'verifySale'])->middleware('permission:btn.approve')->name('bookings.verify');
            Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('permission:btn.delete')->name('bookings.cancel');
            Route::post('/bookings/{booking}/payments', [BookingController::class, 'recordPayment'])->middleware('permission:btn.create')->name('bookings.payments.store');
            Route::patch('/bookings/{booking}/payments/{payment}/verify', [BookingController::class, 'verifyPayment'])->middleware('role:super_admin')->name('bookings.payments.verify');
            Route::patch('/bookings/{booking}/payments/{payment}/reject', [BookingController::class, 'rejectPayment'])->middleware('role:super_admin')->name('bookings.payments.reject');
        });

        // Phase 2-4: Accounts, Commissions, Payouts & Reports (Permission-Controlled)
        Route::middleware('permission:module.accounts')->group(function (): void {
            Route::get('/brokerage', [BrokerageController::class, 'index'])->name('brokerage.index');
            Route::post('/brokerage', [BrokerageController::class, 'store'])->middleware('permission:btn.create')->name('brokerage.store');
            Route::put('/brokerage/{receipt}', [BrokerageController::class, 'update'])->middleware('permission:btn.edit')->name('brokerage.update');

            Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
            Route::post('/commissions/{booking}/generate', [CommissionController::class, 'generate'])->middleware('permission:btn.create')->name('commissions.generate');
            Route::patch('/commissions/entries/{entry}/decide', [CommissionController::class, 'decide'])->middleware('permission:btn.approve')->name('commissions.decide');
            Route::post('/commissions/{booking}/credit-volume', [CommissionController::class, 'creditVolume'])->middleware('permission:btn.create')->name('commissions.credit-volume');

            Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
            Route::get('/payouts/batches/{batch}/export', [PayoutController::class, 'exportBatch'])->middleware('permission:btn.export')->name('payouts.batches.export');
            Route::post('/payouts/batches', [PayoutController::class, 'storeBatch'])->middleware('permission:btn.create')->name('payouts.batches.store');
            Route::post('/payouts/batches/{batch}/authorize', [PayoutController::class, 'authorizeBatch'])->middleware('permission:btn.payout_authorize')->name('payouts.batches.authorize');
            Route::patch('/payouts/lines/{line}/disburse', [PayoutController::class, 'disburseLine'])->middleware('permission:btn.approve')->name('payouts.lines.disburse');
            Route::post('/payouts/rules', [PayoutController::class, 'saveRule'])->middleware('permission:btn.edit')->name('payouts.rules.save');
            Route::delete('/payouts/rules/{rule}', [PayoutController::class, 'destroyRule'])->middleware('permission:btn.delete')->name('payouts.rules.destroy');
            Route::post('/payouts/loans', [PayoutController::class, 'storeLoan'])->middleware('permission:btn.create')->name('payouts.loans.store');
            Route::post('/payouts/reversals', [PayoutController::class, 'reverseBooking'])->middleware('permission:btn.reverse')->name('payouts.reversals.store');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [ReportController::class, 'exportCsv'])->middleware('permission:btn.export')->name('reports.export');

            Route::prefix('accounts')
                ->name('accounts.')
                ->group(function (): void {
                    Route::get('/closing-generate', [AccountsController::class, 'generateClosing'])->name('closing-generate');
                    Route::post('/closing-generate', [AccountsController::class, 'storeClosing'])->middleware('permission:btn.payout_authorize')->name('closing-generate.store');
                    Route::get('/closing-reverse', [AccountsController::class, 'reverseClosing'])->name('closing-reverse');
                    Route::post('/closing-reverse', [AccountsController::class, 'destroyClosing'])->middleware('permission:btn.reverse')->name('closing-reverse.store');
                    Route::get('/expense-heads', [AccountsController::class, 'expenseHeads'])->name('expense-heads');
                    Route::post('/expense-heads', [AccountsController::class, 'storeExpenseHead'])->middleware('permission:btn.create')->name('expense-heads.store');
                    Route::put('/expense-heads/{expenseHead}', [AccountsController::class, 'updateExpenseHead'])->middleware('permission:btn.edit')->name('expense-heads.update');
                    Route::get('/expenses/create', [AccountsController::class, 'createExpense'])->middleware('permission:btn.create')->name('expenses.create');
                    Route::post('/expenses', [AccountsController::class, 'storeExpense'])->middleware('permission:btn.create')->name('expenses.store');
                    Route::get('/expense-report', [AccountsController::class, 'expenseReport'])->name('expense-report');
                    Route::get('/direct-income-report', [AccountsController::class, 'directIncomeReport'])->name('direct-income-report');
                    Route::get('/level-income-report', [AccountsController::class, 'levelIncomeReport'])->name('level-income-report');
                    Route::get('/transaction-report', [AccountsController::class, 'transactionReport'])->name('transaction-report');
                    Route::get('/business-report', [AccountsController::class, 'businessReport'])->name('business-report');
                });
        });

        // Phase 5: Admin Rewards, Announcements & Associate Support Hub
        Route::middleware('permission:module.engagement')->group(function (): void {
            Route::get('/engagement', [EngagementController::class, 'index'])->name('engagement.index');
            Route::patch('/engagement/rewards/{claim}/decide', [EngagementController::class, 'decideReward'])->middleware('permission:btn.approve')->name('engagement.rewards.decide');
            Route::patch('/engagement/tickets/{ticket}/reply', [EngagementController::class, 'replyTicket'])->middleware('permission:btn.edit')->name('engagement.tickets.reply');
            Route::post('/engagement/announcements', [EngagementController::class, 'storeAnnouncement'])->middleware('permission:btn.create')->name('engagement.announcements.store');
            Route::patch('/engagement/announcements/{announcement}/toggle', [EngagementController::class, 'toggleAnnouncement'])->middleware('permission:btn.edit')->name('engagement.announcements.toggle');
        });
    });

Route::prefix('associate')
    ->name('associate.')
    ->middleware(['auth', 'role:associate'])
    ->group(function (): void {
        Route::get('/dashboard', [AssociateDashboardController::class, 'index'])->name('dashboard');
        Route::post('/leads', [AssociateDashboardController::class, 'storeLead'])->name('leads.store');
        Route::post('/rewards/{slab}/claim', [AssociateDashboardController::class, 'claimReward'])->name('rewards.claim');
        Route::post('/tickets', [AssociateDashboardController::class, 'storeTicket'])->name('tickets.store');
        Route::post('/kyc', [AssociateDashboardController::class, 'submitKyc'])->name('kyc.submit');
        Route::put('/profile', [AssociateDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('/payouts/{payoutLine}/statement', [AssociateDashboardController::class, 'payoutStatement'])->name('payouts.statement');
        Route::get('/welcome-letter', [AssociateDashboardController::class, 'welcomeLetter'])->name('welcome-letter');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/profile-photo/{user}', [DocumentController::class, 'profilePhoto'])->name('profile.photo');
    Route::get('/associates/{associate}/kyc-documents/{type}', [DocumentController::class, 'kycDocument'])->name('documents.kyc');
    Route::get('/payments/{payment}/slip', [DocumentController::class, 'paymentSlip'])->name('documents.payment-slip');
    Route::get('/bookings/{booking}/registry-document', [DocumentController::class, 'registryDocument'])->name('documents.registry');
});

Route::get('/projects/{project}/documents/{index}', [DocumentController::class, 'projectDocument'])->name('documents.project');

Route::prefix('customer')
    ->name('customer.')
    ->middleware(['auth', 'role:customer'])
    ->group(function (): void {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/bookings/{booking}/invoice', [CustomerDashboardController::class, 'invoice'])->name('bookings.invoice');
        Route::post('/plots/{plot}/inquire', [CustomerDashboardController::class, 'inquirePlot'])->name('plots.inquire');
        Route::put('/profile', [CustomerDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('/tickets', [CustomerDashboardController::class, 'storeTicket'])->name('tickets.store');
    });
