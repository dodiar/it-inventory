<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetRequest;
use App\Http\Requests\Assets\StoreAssetTransferRequest;
use App\Http\Requests\Assets\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\MaintenanceTicket;
use App\Services\Assets\AssetRegistrationService;
use App\Services\Assets\AssetSoftDeleteService;
use App\Services\Assets\AssetTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetWebController extends Controller
{
    public function __construct(
        private readonly AssetRegistrationService $registrationService,
        private readonly AssetSoftDeleteService $softDeleteService,
        private readonly AssetTransferService $transferService,
    ) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Asset::class);
            $query = Asset::onlyTrashed()->with(['item' => fn ($q) => $q->withTrashed(), 'currentLocation' => fn ($q) => $q->withTrashed()])->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Asset::class);
            $query = Asset::query()->with(['item' => fn ($q) => $q->withTrashed(), 'currentLocation' => fn ($q) => $q->withTrashed()])->latest('id');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if (! $isTrash && $request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if (! $isTrash && $request->filled('asset_condition')) {
            $query->where('asset_condition', $request->string('asset_condition')->toString());
        }

        if (! $isTrash && $request->filled('current_location_id')) {
            $query->where('current_location_id', $request->integer('current_location_id'));
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = Asset::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('assets.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'serializedItems' => Item::query()->where('tracking_mode', 'SERIALIZED')->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);
        $this->registrationService->register($request->validated(), $request->user());

        return redirect()->route('assets.index')->with('success', 'Aset berhasil diregistrasi.');
    }

    public function show(Asset $asset): View
    {
        $this->authorize('view', $asset);

        $canViewTrashedTickets = auth()->user()?->can('viewTrashed', MaintenanceTicket::class) ?? false;

        $asset->load([
            'item' => fn ($q) => $q->withTrashed()->with(['category', 'unit']),
            'currentLocation' => fn ($q) => $q->withTrashed(),
            'registeredBy' => fn ($q) => $q->withTrashed(),
            'activeAssignment.employee' => fn ($q) => $q->withTrashed(),
            'assignments' => fn ($q) => $q->with(['employee' => fn ($eq) => $eq->withTrashed()])->latest('issued_at')->latest('id'),
            'movements' => fn ($q) => $q->with(['fromLocation' => fn ($lq) => $lq->withTrashed(), 'toLocation' => fn ($lq) => $lq->withTrashed()])->latest('moved_at')->latest('id'),
            'maintenanceTickets' => fn ($q) => ($canViewTrashedTickets ? $q->withTrashed() : $q)->latest('reported_at')->latest('id'),
            'retirement.approvedBy' => fn ($q) => $q->withTrashed(),
        ]);

        return view('assets.show', [
            'asset' => $asset,
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);
        $this->registrationService->updateMetadata($asset, $request->validated(), $request->user());

        return redirect()->route('assets.index')->with('success', 'Metadata aset berhasil diperbarui.');
    }

    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('delete', $asset);
        $this->softDeleteService->trash($asset, $request->user());

        return redirect()->route('assets.index')->with('success', 'Aset dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $asset = Asset::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $asset);
        $this->softDeleteService->restore($id, $request->user());

        return redirect()->route('assets.index', ['trash' => 1])->with('success', 'Aset berhasil dipulihkan.');
    }

    public function transfer(StoreAssetTransferRequest $request): RedirectResponse
    {
        $this->authorize('create', AssetMovement::class);
        $movement = $this->transferService->transfer($request->validated(), $request->user());

        return redirect()->route('assets.show', $movement->asset_id)->with('success', 'Mutasi lokasi aset berhasil dicatat.');
    }
}
