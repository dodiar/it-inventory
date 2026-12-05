<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ReverseStockMovementRequest;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Http\Requests\Inventory\StoreStockIssueRequest;
use App\Http\Requests\Inventory\StoreStockReceiptRequest;
use App\Http\Requests\Inventory\StoreStockTransferRequest;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockMovement;
use App\Services\Inventory\StockAdjustmentService;
use App\Services\Inventory\StockIssueService;
use App\Services\Inventory\StockReceiptService;
use App\Services\Inventory\StockReversalService;
use App\Services\Inventory\StockTransferService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementWebController extends Controller
{
    public function __construct(
        private readonly StockReceiptService $receiptService,
        private readonly StockIssueService $issueService,
        private readonly StockTransferService $transferService,
        private readonly StockAdjustmentService $adjustmentService,
        private readonly StockReversalService $reversalService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockMovement::class);

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = StockMovement::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed(),
                'sourceLocation' => fn ($q) => $q->withTrashed(),
                'destinationLocation' => fn ($q) => $q->withTrashed(),
                'employee' => fn ($q) => $q->withTrashed(),
            ])
            ->withExists('reversal')
            ->latest('occurred_at')
            ->latest('id');

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->string('movement_type')->toString());
        }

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

        return view('stock-movements.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'quantityItems' => Item::query()->where('tracking_mode', 'QUANTITY')->where('is_active', true)->orderBy('name')->get(),
            'stockLocations' => Location::query()->where('is_stock_location', true)->where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function receipt(StoreStockReceiptRequest $request): RedirectResponse
    {
        $this->authorize('create', StockMovement::class);
        $this->receiptService->handle($request->validated(), $request->user());

        return redirect()->route('stock-movements.index')->with('success', 'Penerimaan stok berhasil dicatat.');
    }

    public function issue(StoreStockIssueRequest $request): RedirectResponse
    {
        $this->authorize('create', StockMovement::class);
        $this->issueService->handle($request->validated(), $request->user());

        return redirect()->route('stock-movements.index')->with('success', 'Pengeluaran stok berhasil dicatat.');
    }

    public function transfer(StoreStockTransferRequest $request): RedirectResponse
    {
        $this->authorize('create', StockMovement::class);
        $this->transferService->handle($request->validated(), $request->user());

        return redirect()->route('stock-movements.index')->with('success', 'Transfer stok berhasil dicatat.');
    }

    public function adjustment(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        $this->authorize('create', StockMovement::class);
        $this->adjustmentService->handle($request->validated(), $request->user());

        return redirect()->route('stock-movements.index')->with('success', 'Penyesuaian stok berhasil dicatat.');
    }

    public function reverse(ReverseStockMovementRequest $request, StockMovement $stockMovement): RedirectResponse
    {
        $this->authorize('reverse', $stockMovement);
        $this->reversalService->handle($stockMovement, $request->user(), $request->validated('reason'));

        return redirect()->route('stock-movements.index')->with('success', 'Reversal transaksi berhasil dicatat.');
    }
}
