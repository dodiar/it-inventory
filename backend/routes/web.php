<?php

use App\Http\Controllers\Web\AssetAssignmentWebController;
use App\Http\Controllers\Web\AssetRetirementWebController;
use App\Http\Controllers\Web\AssetWebController;
use App\Http\Controllers\Web\AuditLogWebController;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DepartmentWebController;
use App\Http\Controllers\Web\EmployeeWebController;
use App\Http\Controllers\Web\ItemWebController;
use App\Http\Controllers\Web\LocationWebController;
use App\Http\Controllers\Web\MaintenanceTicketWebController;
use App\Http\Controllers\Web\ReportWebController;
use App\Http\Controllers\Web\RoleWebController;
use App\Http\Controllers\Web\StockBalanceWebController;
use App\Http\Controllers\Web\StockMovementWebController;
use App\Http\Controllers\Web\UnitWebController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.perform');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    $registerMasterWeb = function (string $uri, string $name, string $controller, string $param): void {
        Route::get($uri, [$controller, 'index'])->name("{$name}.index");
        Route::post($uri, [$controller, 'store'])->name("{$name}.store");
        Route::patch("{$uri}/{{$param}}", [$controller, 'update'])->name("{$name}.update");
        Route::delete("{$uri}/{{$param}}", [$controller, 'destroy'])->name("{$name}.destroy");
        Route::post("{$uri}/{id}/restore", [$controller, 'restore'])->whereNumber('id')->name("{$name}.restore");
    };

    $registerMasterWeb('/items', 'items', ItemWebController::class, 'item');
    $registerMasterWeb('/categories', 'categories', CategoryWebController::class, 'category');
    $registerMasterWeb('/units', 'units', UnitWebController::class, 'unit');
    $registerMasterWeb('/locations', 'locations', LocationWebController::class, 'location');
    $registerMasterWeb('/departments', 'departments', DepartmentWebController::class, 'department');
    $registerMasterWeb('/employees', 'employees', EmployeeWebController::class, 'employee');
    $registerMasterWeb('/users', 'users', UserWebController::class, 'user');
    $registerMasterWeb('/roles', 'roles', RoleWebController::class, 'role');

    Route::get('/stock-balances', [StockBalanceWebController::class, 'index'])->name('stock-balances.index');
    Route::get('/stock-movements', [StockMovementWebController::class, 'index'])->name('stock-movements.index');
    Route::post('/stock-receipts', [StockMovementWebController::class, 'receipt'])->name('stock-receipts.store');
    Route::post('/stock-issues', [StockMovementWebController::class, 'issue'])->name('stock-issues.store');
    Route::post('/stock-transfers', [StockMovementWebController::class, 'transfer'])->name('stock-transfers.store');
    Route::post('/stock-adjustments', [StockMovementWebController::class, 'adjustment'])->name('stock-adjustments.store');
    Route::post('/stock-movements/{stockMovement}/reverse', [StockMovementWebController::class, 'reverse'])->name('stock-movements.reverse');

    Route::get('/assets', [AssetWebController::class, 'index'])->name('assets.index');
    Route::post('/assets', [AssetWebController::class, 'store'])->name('assets.store');
    Route::get('/assets/{asset}', [AssetWebController::class, 'show'])->whereNumber('asset')->name('assets.show');
    Route::patch('/assets/{asset}', [AssetWebController::class, 'update'])->name('assets.update');
    Route::delete('/assets/{asset}', [AssetWebController::class, 'destroy'])->name('assets.destroy');
    Route::post('/assets/{id}/restore', [AssetWebController::class, 'restore'])->whereNumber('id')->name('assets.restore');
    Route::post('/asset-transfers', [AssetWebController::class, 'transfer'])->name('asset-transfers.store');

    Route::get('/asset-assignments', [AssetAssignmentWebController::class, 'index'])->name('asset-assignments.index');
    Route::post('/asset-assignments', [AssetAssignmentWebController::class, 'store'])->name('asset-assignments.store');
    Route::post('/asset-assignments/{assignment}/return', [AssetAssignmentWebController::class, 'returnAsset'])->name('asset-assignments.return');

    Route::get('/maintenance-tickets', [MaintenanceTicketWebController::class, 'index'])->name('maintenance-tickets.index');
    Route::post('/maintenance-tickets', [MaintenanceTicketWebController::class, 'store'])->name('maintenance-tickets.store');
    Route::patch('/maintenance-tickets/{maintenanceTicket}', [MaintenanceTicketWebController::class, 'update'])->name('maintenance-tickets.update');
    Route::delete('/maintenance-tickets/{maintenanceTicket}', [MaintenanceTicketWebController::class, 'destroy'])->name('maintenance-tickets.destroy');
    Route::post('/maintenance-tickets/{id}/restore', [MaintenanceTicketWebController::class, 'restore'])->whereNumber('id')->name('maintenance-tickets.restore');

    Route::get('/asset-retirements', [AssetRetirementWebController::class, 'index'])->name('asset-retirements.index');
    Route::post('/asset-retirements', [AssetRetirementWebController::class, 'store'])->name('asset-retirements.store');

    Route::get('/reports/stock', [ReportWebController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/assets', [ReportWebController::class, 'assets'])->name('reports.assets');
    Route::get('/reports/stock-ledger', [ReportWebController::class, 'stockLedger'])->name('reports.stock-ledger');

    Route::get('/audit-logs', [AuditLogWebController::class, 'index'])->name('audit-logs.index');
});
