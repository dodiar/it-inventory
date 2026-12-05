<?php

namespace App\Services\Reports;

use App\Models\Asset;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InventoryReportQueryService
{
    /**
     * @return Builder<StockBalance>
     */
    public function stockQuery(Request $request): Builder
    {
        $query = StockBalance::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with([
                    'unit' => fn ($uq) => $uq->withTrashed(),
                    'category' => fn ($cq) => $cq->withTrashed(),
                ]),
                'location' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('id');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->integer('item_id'));
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');
            $query->whereHas('item', fn ($iq) => $iq->withTrashed()->where('category_id', $categoryId));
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

        return $query;
    }

    /**
     * @return Builder<Asset>
     */
    public function assetsQuery(Request $request): Builder
    {
        $query = Asset::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with([
                    'category' => fn ($cq) => $cq->withTrashed(),
                    'unit' => fn ($uq) => $uq->withTrashed(),
                ]),
                'currentLocation' => fn ($q) => $q->withTrashed(),
                'registeredBy' => fn ($q) => $q->withTrashed(),
                'activeAssignment.employee' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('id');

        if ($request->filled('location_id')) {
            $query->where('current_location_id', $request->integer('location_id'));
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');
            $query->whereHas('item', fn ($iq) => $iq->withTrashed()->where('category_id', $categoryId));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('asset_condition')) {
            $query->where('asset_condition', $request->string('asset_condition')->toString());
        }

        if ($request->filled('employee_id')) {
            $employeeId = $request->integer('employee_id');
            $query->whereHas('activeAssignment', fn ($aq) => $aq->where('employee_id', $employeeId));
        }

        return $query;
    }

    /**
     * @param  Builder<Asset>  $query
     * @return array<string, int>
     */
    public function assetStatusSummary(Builder $query): array
    {
        return (clone $query)
            ->reorder()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }

    /**
     * @return Builder<StockMovement>
     */
    public function stockLedgerQuery(Request $request): Builder
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = StockMovement::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with(['unit' => fn ($uq) => $uq->withTrashed()]),
                'sourceLocation' => fn ($q) => $q->withTrashed(),
                'destinationLocation' => fn ($q) => $q->withTrashed(),
                'employee' => fn ($q) => $q->withTrashed(),
                'createdBy' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('occurred_at')
            ->orderBy('id');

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

        if ($request->filled('date_from')) {
            $query->where('occurred_at', '>=', Carbon::parse($request->string('date_from')->toString())->startOfDay());
        }

        if ($request->filled('date_to')) {
            $query->where('occurred_at', '<=', Carbon::parse($request->string('date_to')->toString())->endOfDay());
        }

        return $query;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stockLedgerReconciliation(Request $request): ?array
    {
        if (! $request->filled('item_id') || ! $request->filled('location_id')) {
            return null;
        }

        $itemId = $request->integer('item_id');
        $locationId = $request->integer('location_id');

        $inTotal = (string) (StockMovement::query()
            ->where('item_id', $itemId)
            ->where('to_location_id', $locationId)
            ->sum('quantity') ?? '0');

        $outTotal = (string) (StockMovement::query()
            ->where('item_id', $itemId)
            ->where('from_location_id', $locationId)
            ->sum('quantity') ?? '0');

        $ledgerNet = bcsub($inTotal, $outTotal, 3);
        $balanceQty = (string) (StockBalance::query()
            ->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->value('quantity') ?? '0.000');
        $balanceFormatted = bcadd($balanceQty, '0', 3);
        $discrepancy = bcsub($balanceFormatted, $ledgerNet, 3);

        return [
            'scope' => 'all_time',
            'item_id' => $itemId,
            'location_id' => $locationId,
            'ledger_net_quantity' => $ledgerNet,
            'current_balance_quantity' => $balanceFormatted,
            'discrepancy' => $discrepancy,
            'is_balanced' => bccomp($discrepancy, '0.000', 3) === 0,
        ];
    }
}
