<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetRetirementRequest;
use App\Http\Resources\AssetRetirementResource;
use App\Models\AssetRetirement;
use App\Services\Assets\AssetRetirementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssetRetirementController extends Controller
{
    public function __construct(private readonly AssetRetirementService $retirementService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AssetRetirement::class);

        $query = AssetRetirement::query()
            ->with([
                'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
                'approvedBy' => fn ($q) => $q->withTrashed(),
                'recordedBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('effective_at')
            ->latest('id');

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->integer('asset_id'));
        }

        if ($request->filled('retirement_type')) {
            $query->where('retirement_type', $request->string('retirement_type')->toString());
        }

        return AssetRetirementResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreAssetRetirementRequest $request): JsonResponse
    {
        $this->authorize('create', AssetRetirement::class);

        $retirement = $this->retirementService->retire($request->validated(), $request->user());

        return response()->json([
            'data' => new AssetRetirementResource($retirement),
            'message' => 'Retirement aset berhasil dicatat.',
        ], 201);
    }

    public function show(AssetRetirement $assetRetirement): JsonResponse
    {
        $this->authorize('view', $assetRetirement);

        $assetRetirement->load([
            'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
            'approvedBy' => fn ($q) => $q->withTrashed(),
            'recordedBy' => fn ($q) => $q->withTrashed(),
        ]);

        return response()->json([
            'data' => new AssetRetirementResource($assetRetirement),
            'message' => 'OK',
        ]);
    }
}
