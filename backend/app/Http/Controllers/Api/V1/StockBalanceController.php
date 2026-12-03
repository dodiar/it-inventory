<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockBalanceResource;
use App\Models\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockBalanceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', StockBalance::class);

        $query = StockBalance::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with(['unit', 'category']),
                'location' => fn ($q) => $q->withTrashed(),
            ])
            ->orderByDesc('updated_at');

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->integer('item_id'));
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        if ($request->filled('sku')) {
            $sku = addcslashes($request->string('sku')->toString(), '%_\\');
            $query->whereHas('item', fn ($q) => $q->withTrashed()->where('sku', 'like', "%{$sku}%"));
        }

        if ($request->boolean('only_positive')) {
            $query->where('quantity', '>', 0);
        }

        if ($request->boolean('below_min')) {
            $query->whereColumn('quantity', '<=', 'min_quantity');
        }

        return StockBalanceResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }
}
