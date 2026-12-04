<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ReverseStockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Services\Inventory\StockReversalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockReversalService $reversalService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', StockMovement::class);

        $query = StockMovement::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed(),
                'sourceLocation' => fn ($q) => $q->withTrashed(),
                'destinationLocation' => fn ($q) => $q->withTrashed(),
                'employee' => fn ($q) => $q->withTrashed(),
                'createdBy' => fn ($q) => $q->withTrashed(),
                'reversalOf',
            ])
            ->withExists('reversal')
            ->latest('occurred_at')
            ->latest('id');

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->integer('item_id'));
        }

        if ($request->filled('location_id')) {
            $locationId = $request->integer('location_id');
            $query->where(function ($q) use ($locationId): void {
                $q->where('from_location_id', $locationId)
                    ->orWhere('to_location_id', $locationId);
            });
        }

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->string('movement_type')->toString());
        }

        if ($request->filled('movement_no')) {
            $query->where('movement_no', $request->string('movement_no')->toString());
        }

        if ($request->filled('date_from')) {
            $query->where('occurred_at', '>=', Carbon::parse($request->string('date_from')->toString())->startOfDay());
        }

        if ($request->filled('date_to')) {
            $query->where('occurred_at', '<=', Carbon::parse($request->string('date_to')->toString())->endOfDay());
        }

        return StockMovementResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function show(StockMovement $stockMovement): JsonResponse
    {
        $this->authorize('view', $stockMovement);

        $stockMovement->load([
            'item' => fn ($q) => $q->withTrashed(),
            'sourceLocation' => fn ($q) => $q->withTrashed(),
            'destinationLocation' => fn ($q) => $q->withTrashed(),
            'employee' => fn ($q) => $q->withTrashed(),
            'createdBy' => fn ($q) => $q->withTrashed(),
            'reversalOf',
        ])->loadExists('reversal');

        return response()->json([
            'data' => new StockMovementResource($stockMovement),
            'message' => 'OK',
        ]);
    }

    public function reverse(ReverseStockMovementRequest $request, StockMovement $stockMovement): JsonResponse
    {
        $this->authorize('reverse', $stockMovement);

        $reversal = $this->reversalService->handle(
            $stockMovement,
            $request->user(),
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new StockMovementResource($reversal),
            'message' => 'Transaksi stok berhasil di-reverse.',
        ], 201);
    }
}
