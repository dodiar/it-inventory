<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetTransferRequest;
use App\Http\Resources\AssetMovementResource;
use App\Models\AssetMovement;
use App\Services\Assets\AssetTransferService;
use Illuminate\Http\JsonResponse;

class AssetTransferController extends Controller
{
    public function __construct(private readonly AssetTransferService $transferService) {}

    public function store(StoreAssetTransferRequest $request): JsonResponse
    {
        $this->authorize('create', AssetMovement::class);

        $movement = $this->transferService->transfer($request->validated(), $request->user());

        return response()->json([
            'data' => new AssetMovementResource($movement),
            'message' => 'Mutasi lokasi aset berhasil dicatat.',
        ], 201);
    }
}
