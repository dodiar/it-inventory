<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\InventoryReportController;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Services\Reports\InventoryReportQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportWebController extends Controller
{
    public function __construct(private readonly InventoryReportQueryService $queryService) {}

    public function stock(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');

        if ($request->string('format')->lower()->toString() === 'csv') {
            return app(InventoryReportController::class)->stock($request);
        }

        $query = $this->queryService->stockQuery($request);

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

        $query = $this->queryService->assetsQuery($request);
        $summary = $this->queryService->assetStatusSummary($query);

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

        $query = $this->queryService->stockLedgerQuery($request);
        $reconciliation = $this->queryService->stockLedgerReconciliation($request);

        return view('reports.stock-ledger', [
            'rows' => $query->paginate(15)->withQueryString(),
            'reconciliation' => $reconciliation,
            'items' => Item::query()->where('tracking_mode', 'QUANTITY')->orderBy('name')->get(),
            'locations' => Location::query()->where('is_stock_location', true)->orderBy('name')->get(),
        ]);
    }
}
