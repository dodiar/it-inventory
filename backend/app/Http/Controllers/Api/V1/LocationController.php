<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\Master\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Location::class);

        $query = Location::query()->with('parent')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('location_type')) {
            $query->where('location_type', $request->string('location_type')->toString());
        }

        if ($request->has('is_stock_location')) {
            $query->where('is_stock_location', $request->boolean('is_stock_location'));
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->integer('parent_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return LocationResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $this->authorize('create', Location::class);

        $location = $this->locationService->create($request->validated(), $request->user());

        return response()->json([
            'data' => new LocationResource($location),
            'message' => 'Lokasi berhasil dibuat.',
        ], 201);
    }

    public function show(Location $location): JsonResponse
    {
        $this->authorize('view', $location);

        return response()->json([
            'data' => new LocationResource($location->load('parent')),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): JsonResponse
    {
        $this->authorize('update', $location);

        $updated = $this->locationService->update($location, $request->validated(), $request->user());

        return response()->json([
            'data' => new LocationResource($updated),
            'message' => 'Lokasi berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        $this->authorize('delete', $location);

        $this->locationService->trash($location, $request->user());

        return response()->json([
            'message' => 'Lokasi berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Location::class);

        $locations = Location::onlyTrashed()->with('parent')->latest('deleted_at')->paginate($this->perPage($request));

        return LocationResource::collection($locations)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $location = Location::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $location);

        $restored = $this->locationService->restore($id, $request->user());

        return response()->json([
            'data' => new LocationResource($restored),
            'message' => 'Lokasi berhasil dipulihkan.',
        ]);
    }
}
