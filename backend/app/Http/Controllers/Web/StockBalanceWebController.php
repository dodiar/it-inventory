<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\StockBalance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockBalanceWebController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockBalance::class);

        $query = StockBalance::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with('unit'),
                'location' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('id');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        if ($request->boolean('below_min')) {
            $query->whereColumn('quantity', '<=', 'min_quantity');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->whereHas('item', function ($iq) use ($search): void {
                $iq->withTrashed()->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            });
        }

        return view('stock-balances.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'stockLocations' => Location::query()->where('is_stock_location', true)->orderBy('name')->get(),
        ]);
    }
}
