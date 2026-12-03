<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockReceiptRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\Inventory\StockReceiptService;
use Illuminate\Http\JsonResponse;

class StockReceiptController extends Controller
{
    public function __construct(private readonly StockReceiptService $receiptService) {}

    public function store(StoreStockReceiptRequest $request): JsonResponse
    {
        $this->authorize('create', StockMovement::class);

        $movement = $this->receiptService->handle($request->validated(), $request->user());

        return response()->json([
            'data' => new StockMovementResource($movement),
            'message' => 'Penerimaan stok berhasil dicatat.',
        ], 201);
    }
}
