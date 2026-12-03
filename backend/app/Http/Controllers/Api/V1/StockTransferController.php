<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockTransferRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\Inventory\StockTransferService;
use Illuminate\Http\JsonResponse;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $transferService) {}

    public function store(StoreStockTransferRequest $request): JsonResponse
    {
        $this->authorize('create', StockMovement::class);

        $movement = $this->transferService->handle($request->validated(), $request->user());

        return response()->json([
            'data' => new StockMovementResource($movement),
            'message' => 'Transfer stok berhasil dicatat.',
        ], 201);
    }
}
