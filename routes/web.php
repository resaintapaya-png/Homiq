<?php

use App\Http\Controllers\Admin\StaffAccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Billing\BillController;
use App\Http\Controllers\Billing\GenerateBillsController;
use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Maintenance\MaintenanceController;
use App\Http\Controllers\Portal\BillController as PortalBillController;
use App\Http\Controllers\Portal\HomeController as PortalHomeController;
use App\Http\Controllers\Portal\PaymentController as PortalPaymentController;
use App\Http\Controllers\Portal\RequestController as PortalRequestController;
use App\Http\Controllers\Portal\StatementController as PortalStatementController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Rooms\RoomController;
use App\Http\Controllers\Rooms\RoomRateController;
use App\Http\Controllers\Rooms\RoomStatusController;
use App\Http\Controllers\Stays\MoveInController;
use App\Http\Controllers\Stays\MoveOutController;
use App\Http\Controllers\Stays\TransferController;
use App\Http\Controllers\Tenants\TenantController;
use App\Http\Controllers\Tenants\TenantLoginController;
use App\Http\Controllers\Tenants\TenantStatementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    return $user ? redirect()->route($user->homeRoute()) : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Staff and admin
Route::middleware(['auth', 'active', 'role:admin,staff'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('rooms', RoomController::class);
    Route::resource('tenants', TenantController::class);

    Route::get('/stays/create', [MoveInController::class, 'create'])->name('stays.create');
    Route::post('/stays', [MoveInController::class, 'store'])->name('stays.store');
    Route::get('/stays/{stay}/move-out', [MoveOutController::class, 'create'])->name('stays.move-out');
    Route::post('/stays/{stay}/move-out', [MoveOutController::class, 'store'])->name('stays.move-out.store');
    Route::get('/stays/{stay}/transfer', [TransferController::class, 'create'])->name('stays.transfer');
    Route::post('/stays/{stay}/transfer', [TransferController::class, 'store'])->name('stays.transfer.store');

    Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('/bills/generate', GenerateBillsController::class)->name('bills.generate');
    Route::get('/bills/{bill}', [BillController::class, 'show'])->name('bills.show');
    Route::put('/bills/{bill}/charges', [BillController::class, 'update'])->name('bills.charges');
    Route::get('/bills/{bill}/print', [BillController::class, 'print'])->name('bills.print');
    Route::post('/bills/{bill}/payments', [PaymentController::class, 'store'])->name('bills.payments.store');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'show'])->name('maintenance.show');
    Route::put('/maintenance/{maintenanceRequest}/status', [MaintenanceController::class, 'updateStatus'])->name('maintenance.status');

    Route::get('/tenants/{tenant}/statement', TenantStatementController::class)->name('tenants.statement');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/collections', [ReportController::class, 'collections'])->name('reports.collections');
    Route::get('/reports/balances', [ReportController::class, 'balances'])->name('reports.balances');

    Route::post('/tenants/{tenant}/login', [TenantLoginController::class, 'store'])->name('tenants.login.store');
    Route::put('/tenants/{tenant}/login', [TenantLoginController::class, 'update'])->name('tenants.login.update');

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::patch('/rooms/{room}/rate', RoomRateController::class)->name('rooms.rate');
        Route::patch('/rooms/{room}/close', [RoomStatusController::class, 'close'])->name('rooms.close');
        Route::patch('/rooms/{room}/reopen', [RoomStatusController::class, 'reopen'])->name('rooms.reopen');

        Route::get('/staff', [StaffAccountController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffAccountController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffAccountController::class, 'store'])->name('staff.store');
        Route::get('/staff/{user}/edit', [StaffAccountController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{user}', [StaffAccountController::class, 'update'])->name('staff.update');
        Route::put('/staff/{user}/password', [StaffAccountController::class, 'password'])->name('staff.password');
        Route::patch('/staff/{user}/deactivate', [StaffAccountController::class, 'deactivate'])->name('staff.deactivate');
        Route::patch('/staff/{user}/reactivate', [StaffAccountController::class, 'reactivate'])->name('staff.reactivate');
    });
});

// Tenant portal
Route::middleware(['auth', 'active', 'role:tenant'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', PortalHomeController::class)->name('home');
    Route::get('/bills', [PortalBillController::class, 'index'])->name('bills.index');
    Route::get('/bills/{bill}', [PortalBillController::class, 'show'])->name('bills.show');
    Route::get('/bills/{bill}/print', [PortalBillController::class, 'print'])->name('bills.print');
    Route::get('/payments', PortalPaymentController::class)->name('payments');
    Route::get('/statement', PortalStatementController::class)->name('statement');
    Route::get('/requests', [PortalRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [PortalRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [PortalRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{maintenanceRequest}', [PortalRequestController::class, 'show'])->name('requests.show');
});

// Component reference page, local environment only.
if (app()->environment('local')) {
    Route::middleware(['auth', 'active', 'role:admin,staff'])->group(function () {
        Route::view('/dashboard/components', 'ui.components')->name('ui.components');
    });
}
