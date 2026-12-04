<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreMaintenanceTicketRequest;
use App\Http\Requests\Assets\UpdateMaintenanceTicketRequest;
use App\Http\Resources\MaintenanceTicketResource;
use App\Models\MaintenanceTicket;
use App\Services\Assets\AssetMaintenanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MaintenanceTicketController extends Controller
{
    public function __construct(private readonly AssetMaintenanceService $maintenanceService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', MaintenanceTicket::class);

        $query = MaintenanceTicket::query()
            ->with([
                'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
                'reportedBy' => fn ($q) => $q->withTrashed(),
                'handledBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('reported_at')
            ->latest('id');

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->integer('asset_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('ticket_no', 'like', "%{$search}%")
                    ->orWhere('issue_description', 'like', "%{$search}%");
            });
        }

        return MaintenanceTicketResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreMaintenanceTicketRequest $request): JsonResponse
    {
        $this->authorize('create', MaintenanceTicket::class);

        $ticket = $this->maintenanceService->openTicket($request->validated(), $request->user());

        return response()->json([
            'data' => new MaintenanceTicketResource($ticket),
            'message' => 'Tiket maintenance berhasil dibuat.',
        ], 201);
    }

    public function show(MaintenanceTicket $maintenanceTicket): JsonResponse
    {
        $this->authorize('view', $maintenanceTicket);

        $maintenanceTicket->load([
            'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
            'reportedBy' => fn ($q) => $q->withTrashed(),
            'handledBy' => fn ($q) => $q->withTrashed(),
        ]);

        return response()->json([
            'data' => new MaintenanceTicketResource($maintenanceTicket),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateMaintenanceTicketRequest $request, MaintenanceTicket $maintenanceTicket): JsonResponse
    {
        $this->authorize('update', $maintenanceTicket);

        $updated = $this->maintenanceService->updateTicket($maintenanceTicket, $request->validated(), $request->user());

        return response()->json([
            'data' => new MaintenanceTicketResource($updated),
            'message' => 'Tiket maintenance berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, MaintenanceTicket $maintenanceTicket): JsonResponse
    {
        $this->authorize('delete', $maintenanceTicket);

        $this->maintenanceService->trashTicket($maintenanceTicket, $request->user());

        return response()->json([
            'message' => 'Tiket maintenance berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', MaintenanceTicket::class);

        $tickets = MaintenanceTicket::onlyTrashed()
            ->with([
                'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
                'reportedBy' => fn ($q) => $q->withTrashed(),
                'handledBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('deleted_at')
            ->paginate($this->perPage($request));

        return MaintenanceTicketResource::collection($tickets)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $ticket = MaintenanceTicket::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $ticket);

        $restored = $this->maintenanceService->restoreTicket($id, $request->user());

        return response()->json([
            'data' => new MaintenanceTicketResource($restored),
            'message' => 'Tiket maintenance berhasil dipulihkan.',
        ]);
    }
}
