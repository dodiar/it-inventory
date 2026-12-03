<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Services\Master\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ItemController extends Controller
{
    public function __construct(private readonly ItemService $itemService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Item::class);

        $query = Item::query()->with(['category', 'unit'])->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }

        if ($request->filled('tracking_mode')) {
            $query->where('tracking_mode', $request->string('tracking_mode')->toString());
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return ItemResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        $this->authorize('create', Item::class);

        $item = $this->itemService->create($request->validated(), $request->user());

        return response()->json([
            'data' => new ItemResource($item),
            'message' => 'Item berhasil dibuat.',
        ], 201);
    }

    public function show(Item $item): JsonResponse
    {
        $this->authorize('view', $item);

        return response()->json([
            'data' => new ItemResource($item->load(['category', 'unit'])),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $this->authorize('update', $item);

        $updated = $this->itemService->update($item, $request->validated(), $request->user());

        return response()->json([
            'data' => new ItemResource($updated),
            'message' => 'Item berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Item $item): JsonResponse
    {
        $this->authorize('delete', $item);

        $this->itemService->trash($item, $request->user());

        return response()->json([
            'message' => 'Item berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Item::class);

        $items = Item::onlyTrashed()
            ->with(['category', 'unit'])
            ->latest('deleted_at')
            ->paginate($this->perPage($request));

        return ItemResource::collection($items)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $item = Item::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);

        $restored = $this->itemService->restore($id, $request->user());

        return response()->json([
            'data' => new ItemResource($restored),
            'message' => 'Item berhasil dipulihkan.',
        ]);
    }
}
