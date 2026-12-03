<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockIssueRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\Inventory\StockIssueService;
use Illuminate\Http\JsonResponse;

class StockIssueController extends Controller
{
    public function __construct(private readonly StockIssueService $issueService) {}

    public function store(StoreStockIssueRequest $request): JsonResponse
    {
        $this->authorize('create', StockMovement::class);

        $movement = $this->issueService->handle($request->validated(), $request->user());

        return response()->json([
            'data' => new StockMovementResource($movement),
            'message' => 'Pengeluaran stok berhasil dicatat.',
        ], 201);
    }
}
