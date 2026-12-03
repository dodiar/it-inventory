<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\Inventory\StockAdjustmentService;
use Illuminate\Http\JsonResponse;

class StockAdjustmentController extends Controller
{
    public function __construct(private readonly StockAdjustmentService $adjustmentService) {}

    public function store(StoreStockAdjustmentRequest $request): JsonResponse
    {
        $this->authorize('create', StockMovement::class);

        $movement = $this->adjustmentService->handle($request->validated(), $request->user());

        return response()->json([
            'data' => new StockMovementResource($movement),
            'message' => 'Penyesuaian stok berhasil dicatat.',
        ], 201);
    }
}
