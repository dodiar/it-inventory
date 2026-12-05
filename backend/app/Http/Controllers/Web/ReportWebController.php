<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\InventoryReportController;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportWebController extends Controller
{
    public function stock(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');

        if ($request->string('format')->lower()->toString() === 'csv') {
            return app(InventoryReportController::class)->stock($request);
        }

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

        return view('reports.stock', [
            'rows' => $query->paginate(15)->withQueryString(),
            'locations' => Location::query()->where('is_stock_location', true)->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function assets(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');

        if ($request->string('format')->lower()->toString() === 'csv') {
            return app(InventoryReportController::class)->assets($request);
        }

        $query = Asset::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with(['category' => fn ($cq) => $cq->withTrashed()]),
                'currentLocation' => fn ($q) => $q->withTrashed(),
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

        $summary = (clone $query)
            ->reorder()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return view('reports.assets', [
            'rows' => $query->paginate(15)->withQueryString(),
            'summary' => $summary,
            'locations' => Location::query()->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
            'employees' => Employee::query()->orderBy('name')->get(),
        ]);
    }

    public function stockLedger(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');

        if ($request->string('format')->lower()->toString() === 'csv') {
            return app(InventoryReportController::class)->stockLedger($request);
        }

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = StockMovement::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed(),
                'sourceLocation' => fn ($q) => $q->withTrashed(),
                'destinationLocation' => fn ($q) => $q->withTrashed(),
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

        $reconciliation = null;
        if ($request->filled('item_id') && $request->filled('location_id')) {
            $itemId = $request->integer('item_id');
            $locationId = $request->integer('location_id');

            $inTotal = (string) (StockMovement::query()->where('item_id', $itemId)->where('to_location_id', $locationId)->sum('quantity') ?? '0');
            $outTotal = (string) (StockMovement::query()->where('item_id', $itemId)->where('from_location_id', $locationId)->sum('quantity') ?? '0');
            $ledgerNet = bcsub($inTotal, $outTotal, 3);
            $balanceQty = (string) (StockBalance::query()->where('item_id', $itemId)->where('location_id', $locationId)->value('quantity') ?? '0.000');
            $balanceFormatted = bcadd($balanceQty, '0', 3);
            $discrepancy = bcsub($balanceFormatted, $ledgerNet, 3);

            $reconciliation = [
                'scope' => 'all_time',
                'ledger_net_quantity' => $ledgerNet,
                'current_balance_quantity' => $balanceFormatted,
                'discrepancy' => $discrepancy,
                'is_balanced' => bccomp($discrepancy, '0.000', 3) === 0,
            ];
        }

        return view('reports.stock-ledger', [
            'rows' => $query->paginate(15)->withQueryString(),
            'reconciliation' => $reconciliation,
            'items' => Item::query()->where('tracking_mode', 'QUANTITY')->orderBy('name')->get(),
            'locations' => Location::query()->where('is_stock_location', true)->orderBy('name')->get(),
        ]);
    }
}
