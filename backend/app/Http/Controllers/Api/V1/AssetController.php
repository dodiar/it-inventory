<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetRequest;
use App\Http\Requests\Assets\UpdateAssetRequest;
use App\Http\Resources\AssetMovementResource;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Services\Assets\AssetRegistrationService;
use App\Services\Assets\AssetSoftDeleteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssetController extends Controller
{
    public function __construct(
        private readonly AssetRegistrationService $registrationService,
        private readonly AssetSoftDeleteService $softDeleteService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Asset::class);

        $query = Asset::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with(['category', 'unit']),
                'currentLocation' => fn ($q) => $q->withTrashed(),
                'registeredBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('id');

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->integer('item_id'));
        }

        if ($request->filled('current_location_id')) {
            $query->where('current_location_id', $request->integer('current_location_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('asset_condition')) {
            $query->where('asset_condition', $request->string('asset_condition')->toString());
        }

        return AssetResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreAssetRequest $request): JsonResponse
    {
        $this->authorize('create', Asset::class);

        $asset = $this->registrationService->register($request->validated(), $request->user());

        return response()->json([
            'data' => new AssetResource($asset),
            'message' => 'Aset berhasil diregistrasi.',
        ], 201);
    }

    public function show(Asset $asset): JsonResponse
    {
        $this->authorize('view', $asset);

        $asset->load([
            'item' => fn ($q) => $q->withTrashed()->with(['category', 'unit']),
            'currentLocation' => fn ($q) => $q->withTrashed(),
            'registeredBy' => fn ($q) => $q->withTrashed(),
            'activeAssignment.employee' => fn ($q) => $q->withTrashed(),
        ]);

        return response()->json([
            'data' => new AssetResource($asset),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): JsonResponse
    {
        $this->authorize('update', $asset);

        $updated = $this->registrationService->updateMetadata($asset, $request->validated(), $request->user());

        return response()->json([
            'data' => new AssetResource($updated),
            'message' => 'Metadata aset berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Asset $asset): JsonResponse
    {
        $this->authorize('delete', $asset);

        $this->softDeleteService->trash($asset, $request->user());

        return response()->json([
            'message' => 'Aset berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Asset::class);

        $assets = Asset::onlyTrashed()
            ->with(['item' => fn ($q) => $q->withTrashed(), 'currentLocation' => fn ($q) => $q->withTrashed()])
            ->latest('deleted_at')
            ->paginate($this->perPage($request));

        return AssetResource::collection($assets)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $asset = Asset::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $asset);

        $restored = $this->softDeleteService->restore($id, $request->user());

        return response()->json([
            'data' => new AssetResource($restored),
            'message' => 'Aset berhasil dipulihkan.',
        ]);
    }

    public function movements(Request $request, Asset $asset): AnonymousResourceCollection
    {
        $this->authorize('view', $asset);

        $movements = $asset->movements()
            ->with([
                'fromLocation' => fn ($q) => $q->withTrashed(),
                'toLocation' => fn ($q) => $q->withTrashed(),
                'assignment.employee' => fn ($q) => $q->withTrashed(),
                'createdBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('moved_at')
            ->latest('id')
            ->paginate($this->perPage($request));

        return AssetMovementResource::collection($movements)->additional(['message' => 'OK']);
    }
}
