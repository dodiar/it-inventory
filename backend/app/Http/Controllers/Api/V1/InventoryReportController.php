<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetAssignmentResource;
use App\Http\Resources\AssetMovementResource;
use App\Http\Resources\AssetResource;
use App\Http\Resources\AssetRetirementResource;
use App\Http\Resources\MaintenanceTicketResource;
use App\Http\Resources\StockBalanceResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Asset;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportController extends Controller
{
    public function stock(Request $request): AnonymousResourceCollection|StreamedResponse
    {
        Gate::authorize('view-reports');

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

        if ($request->string('format')->lower()->toString() === 'csv') {
            return response()->streamDownload(function () use ($query): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['SKU', 'Item', 'Category', 'Location', 'Quantity', 'Min Quantity', 'Unit', 'Below Min']);

                foreach ($query->cursor() as $balance) {
                    fputcsv($handle, [
                        $this->sanitizeCsvCell($balance->item?->sku),
                        $this->sanitizeCsvCell($balance->item?->name),
                        $this->sanitizeCsvCell($balance->item?->category?->name),
                        $this->sanitizeCsvCell($balance->location?->name),
                        $balance->quantity,
                        $balance->min_quantity,
                        $this->sanitizeCsvCell($balance->item?->unit?->code),
                        bccomp((string) $balance->quantity, (string) $balance->min_quantity, 3) <= 0 ? 'YES' : 'NO',
                    ]);
                }

                fclose($handle);
            }, 'stock-report.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return StockBalanceResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function assets(Request $request): AnonymousResourceCollection|StreamedResponse
    {
        Gate::authorize('view-reports');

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

        if ($request->string('format')->lower()->toString() === 'csv') {
            return response()->streamDownload(function () use ($query): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Asset Tag', 'Serial Number', 'Item', 'Category', 'Status', 'Condition', 'Location', 'Assigned To']);

                foreach ($query->cursor() as $asset) {
                    fputcsv($handle, [
                        $this->sanitizeCsvCell($asset->asset_tag),
                        $this->sanitizeCsvCell($asset->serial_number),
                        $this->sanitizeCsvCell($asset->item?->name),
                        $this->sanitizeCsvCell($asset->item?->category?->name),
                        $asset->status,
                        $asset->asset_condition,
                        $this->sanitizeCsvCell($asset->currentLocation?->name),
                        $this->sanitizeCsvCell($asset->activeAssignment?->employee?->name),
                    ]);
                }

                fclose($handle);
            }, 'asset-report.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $statusCounts = (clone $query)
            ->reorder()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return AssetResource::collection($query->paginate($this->perPage($request)))
            ->additional([
                'summary' => [
                    'by_status' => $statusCounts,
                ],
                'message' => 'OK',
            ]);
    }

    public function assetHistory(int $asset): JsonResponse
    {
        Gate::authorize('view-reports');

        $assetRecord = Asset::withTrashed()
            ->with([
                'item' => fn ($q) => $q->withTrashed()->with([
                    'category' => fn ($cq) => $cq->withTrashed(),
                    'unit' => fn ($uq) => $uq->withTrashed(),
                ]),
                'currentLocation' => fn ($q) => $q->withTrashed(),
                'registeredBy' => fn ($q) => $q->withTrashed(),
                'assignments' => fn ($q) => $q->with([
                    'employee' => fn ($eq) => $eq->withTrashed(),
                    'assignedBy' => fn ($uq) => $uq->withTrashed(),
                    'returnedBy' => fn ($uq) => $uq->withTrashed(),
                ])->latest('issued_at')->latest('id'),
                'movements' => fn ($q) => $q->with([
                    'fromLocation' => fn ($lq) => $lq->withTrashed(),
                    'toLocation' => fn ($lq) => $lq->withTrashed(),
                    'createdBy' => fn ($uq) => $uq->withTrashed(),
                ])->latest('moved_at')->latest('id'),
                'maintenanceTickets' => fn ($q) => $q->withTrashed()->with([
                    'reportedBy' => fn ($uq) => $uq->withTrashed(),
                    'handledBy' => fn ($uq) => $uq->withTrashed(),
                ])->latest('reported_at')->latest('id'),
                'retirement' => fn ($q) => $q->with([
                    'approvedBy' => fn ($uq) => $uq->withTrashed(),
                    'recordedBy' => fn ($uq) => $uq->withTrashed(),
                ]),
            ])
            ->findOrFail($asset);

        return response()->json([
            'data' => [
                'asset' => new AssetResource($assetRecord),
                'assignments' => AssetAssignmentResource::collection($assetRecord->assignments),
                'movements' => AssetMovementResource::collection($assetRecord->movements),
                'maintenance_tickets' => MaintenanceTicketResource::collection($assetRecord->maintenanceTickets),
                'retirement' => $assetRecord->retirement ? new AssetRetirementResource($assetRecord->retirement) : null,
            ],
            'message' => 'OK',
        ]);
    }

    public function stockLedger(Request $request): AnonymousResourceCollection|StreamedResponse
    {
        Gate::authorize('view-reports');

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

        if ($request->string('format')->lower()->toString() === 'csv') {
            return response()->streamDownload(function () use ($query): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Occurred At', 'Movement No', 'Type', 'SKU', 'Item', 'From Location', 'To Location', 'Quantity', 'Reference No']);

                foreach ($query->cursor() as $movement) {
                    fputcsv($handle, [
                        $movement->occurred_at?->toISOString() ?? '',
                        $this->sanitizeCsvCell($movement->movement_no),
                        $movement->movement_type,
                        $this->sanitizeCsvCell($movement->item?->sku),
                        $this->sanitizeCsvCell($movement->item?->name),
                        $this->sanitizeCsvCell($movement->sourceLocation?->name),
                        $this->sanitizeCsvCell($movement->destinationLocation?->name),
                        $movement->quantity,
                        $this->sanitizeCsvCell($movement->reference_no),
                    ]);
                }

                fclose($handle);
            }, 'stock-ledger-report.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $additional = ['message' => 'OK'];

        if ($request->filled('item_id') && $request->filled('location_id')) {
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

            $additional['reconciliation'] = [
                'scope' => 'all_time',
                'item_id' => $itemId,
                'location_id' => $locationId,
                'ledger_net_quantity' => $ledgerNet,
                'current_balance_quantity' => $balanceFormatted,
                'discrepancy' => $discrepancy,
                'is_balanced' => bccomp($discrepancy, '0.000', 3) === 0,
            ];
        }

        return StockMovementResource::collection($query->paginate($this->perPage($request)))
            ->additional($additional);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
