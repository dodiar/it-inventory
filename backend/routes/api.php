<?php

use App\Http\Controllers\Api\V1\AssetAssignmentController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AssetRetirementController;
use App\Http\Controllers\Api\V1\AssetTransferController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\InventoryReportController;
use App\Http\Controllers\Api\V1\ItemController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MaintenanceTicketController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\StockAdjustmentController;
use App\Http\Controllers\Api\V1\StockBalanceController;
use App\Http\Controllers\Api\V1\StockIssueController;
use App\Http\Controllers\Api\V1\StockMovementController;
use App\Http\Controllers\Api\V1\StockReceiptController;
use App\Http\Controllers\Api\V1\StockTransferController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$registerMasterRoutes = function (string $uri, string $controller, string $parameter): void {
    Route::get("{$uri}/trash", [$controller, 'trash']);
    Route::post("{$uri}/{id}/restore", [$controller, 'restore'])->whereNumber('id');
    Route::get($uri, [$controller, 'index']);
    Route::post($uri, [$controller, 'store']);
    Route::get("{$uri}/{{$parameter}}", [$controller, 'show']);
    Route::patch("{$uri}/{{$parameter}}", [$controller, 'update']);
    Route::delete("{$uri}/{{$parameter}}", [$controller, 'destroy']);
};

Route::prefix('v1')->group(function () use ($registerMasterRoutes): void {
    Route::get('/health', function (): JsonResponse {
        return response()->json([
            'data' => [
                'status' => 'ok',
            ],
            'message' => 'IT Inventory API is healthy.',
        ]);
    });

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active.user'])->group(function () use ($registerMasterRoutes): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        $registerMasterRoutes('/roles', RoleController::class, 'role');
        $registerMasterRoutes('/users', UserController::class, 'user');
        $registerMasterRoutes('/departments', DepartmentController::class, 'department');
        $registerMasterRoutes('/units', UnitController::class, 'unit');
        $registerMasterRoutes('/categories', CategoryController::class, 'category');
        $registerMasterRoutes('/locations', LocationController::class, 'location');
        $registerMasterRoutes('/employees', EmployeeController::class, 'employee');
        $registerMasterRoutes('/items', ItemController::class, 'item');

        Route::get('/stock-balances', [StockBalanceController::class, 'index']);
        Route::get('/stock-movements', [StockMovementController::class, 'index']);
        Route::get('/stock-movements/{stockMovement}', [StockMovementController::class, 'show']);
        Route::post('/stock-movements/{stockMovement}/reverse', [StockMovementController::class, 'reverse']);
        Route::post('/stock-receipts', [StockReceiptController::class, 'store']);
        Route::post('/stock-issues', [StockIssueController::class, 'store']);
        Route::post('/stock-transfers', [StockTransferController::class, 'store']);
        Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store']);

        $registerMasterRoutes('/assets', AssetController::class, 'asset');
        Route::get('/assets/{asset}/movements', [AssetController::class, 'movements']);

        Route::get('/asset-assignments', [AssetAssignmentController::class, 'index']);
        Route::get('/asset-assignments/{assignment}', [AssetAssignmentController::class, 'show']);
        Route::post('/asset-assignments', [AssetAssignmentController::class, 'store']);
        Route::post('/asset-assignments/{assignment}/return', [AssetAssignmentController::class, 'returnAsset']);
        Route::post('/asset-transfers', [AssetTransferController::class, 'store']);

        $registerMasterRoutes('/maintenance-tickets', MaintenanceTicketController::class, 'maintenanceTicket');

        Route::get('/asset-retirements', [AssetRetirementController::class, 'index']);
        Route::post('/asset-retirements', [AssetRetirementController::class, 'store']);
        Route::get('/asset-retirements/{assetRetirement}', [AssetRetirementController::class, 'show']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show']);

        Route::get('/reports/stock', [InventoryReportController::class, 'stock']);
        Route::get('/reports/assets', [InventoryReportController::class, 'assets']);
        Route::get('/reports/asset-history/{asset}', [InventoryReportController::class, 'assetHistory'])->whereNumber('asset');
        Route::get('/reports/stock-ledger', [InventoryReportController::class, 'stockLedger']);
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'active.user']);
