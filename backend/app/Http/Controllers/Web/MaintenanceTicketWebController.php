<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreMaintenanceTicketRequest;
use App\Http\Requests\Assets\UpdateMaintenanceTicketRequest;
use App\Models\Asset;
use App\Models\MaintenanceTicket;
use App\Services\Assets\AssetMaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceTicketWebController extends Controller
{
    public function __construct(private readonly AssetMaintenanceService $maintenanceService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', MaintenanceTicket::class);
            $query = MaintenanceTicket::onlyTrashed()->with(['asset' => fn ($q) => $q->withTrashed()])->latest('deleted_at');
        } else {
            $this->authorize('viewAny', MaintenanceTicket::class);
            $query = MaintenanceTicket::query()->with(['asset' => fn ($q) => $q->withTrashed()])->latest('reported_at')->latest('id');
        }

        if (! $isTrash && $request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('ticket_no', 'like', "%{$search}%")
                    ->orWhere('issue_description', 'like', "%{$search}%");
            });
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = MaintenanceTicket::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('maintenance-tickets.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'availableAssets' => Asset::query()->with('item')->where('status', 'AVAILABLE')->orderBy('asset_tag')->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreMaintenanceTicketRequest $request): RedirectResponse
    {
        $this->authorize('create', MaintenanceTicket::class);
        $ticket = $this->maintenanceService->openTicket($request->validated(), $request->user());

        if ($request->boolean('redirect_to_asset')) {
            return redirect()->route('assets.show', $ticket->asset_id)->with('success', 'Tiket maintenance berhasil dibuka.');
        }

        return redirect()->route('maintenance-tickets.index')->with('success', 'Tiket maintenance berhasil dibuka.');
    }

    public function update(UpdateMaintenanceTicketRequest $request, MaintenanceTicket $maintenanceTicket): RedirectResponse
    {
        $this->authorize('update', $maintenanceTicket);
        $this->maintenanceService->updateTicket($maintenanceTicket, $request->validated(), $request->user());

        return redirect()->route('maintenance-tickets.index')->with('success', 'Tiket maintenance berhasil diperbarui.');
    }

    public function destroy(Request $request, MaintenanceTicket $maintenanceTicket): RedirectResponse
    {
        $this->authorize('delete', $maintenanceTicket);
        $this->maintenanceService->trashTicket($maintenanceTicket, $request->user());

        return redirect()->route('maintenance-tickets.index')->with('success', 'Tiket maintenance dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $ticket = MaintenanceTicket::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $ticket);
        $this->maintenanceService->restoreTicket($id, $request->user());

        return redirect()->route('maintenance-tickets.index', ['trash' => 1])->with('success', 'Tiket maintenance berhasil dipulihkan.');
    }
}
