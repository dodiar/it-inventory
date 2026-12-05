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
use App\Services\Reports\InventoryReportQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportController extends Controller
{
    public function __construct(private readonly InventoryReportQueryService $queryService) {}

    public function stock(Request $request): AnonymousResourceCollection|StreamedResponse
    {
        Gate::authorize('view-reports');

        $query = $this->queryService->stockQuery($request);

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

        $query = $this->queryService->assetsQuery($request);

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

        $statusCounts = $this->queryService->assetStatusSummary($query);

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

        $query = $this->queryService->stockLedgerQuery($request);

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

        $reconciliation = $this->queryService->stockLedgerReconciliation($request);
        if ($reconciliation !== null) {
            $additional['reconciliation'] = $reconciliation;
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
