<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\ReturnAssetAssignmentRequest;
use App\Http\Requests\Assets\StoreAssetAssignmentRequest;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Models\Location;
use App\Services\Assets\AssetAssignmentService;
use App\Services\Assets\AssetReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetAssignmentWebController extends Controller
{
    public function __construct(
        private readonly AssetAssignmentService $assignmentService,
        private readonly AssetReturnService $returnService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', AssetAssignment::class);

        $query = AssetAssignment::query()
            ->with([
                'asset' => fn ($q) => $q->withTrashed()->with('item'),
                'employee' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('issued_at')
            ->latest('id');

        if ($request->has('active_only') && $request->input('active_only') !== '') {
            if ($request->boolean('active_only')) {
                $query->whereNull('returned_at');
            } else {
                $query->whereNotNull('returned_at');
            }
        }

        return view('asset-assignments.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'availableAssets' => Asset::query()->with('item')->where('status', 'AVAILABLE')->orderBy('asset_tag')->get(),
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreAssetAssignmentRequest $request): RedirectResponse
    {
        $this->authorize('create', AssetAssignment::class);
        $assignment = $this->assignmentService->assign($request->validated(), $request->user());

        if ($request->boolean('redirect_to_asset')) {
            return redirect()->route('assets.show', $assignment->asset_id)->with('success', 'Aset berhasil ditugaskan kepada pegawai.');
        }

        return redirect()->route('asset-assignments.index')->with('success', 'Aset berhasil ditugaskan kepada pegawai.');
    }

    public function returnAsset(ReturnAssetAssignmentRequest $request, AssetAssignment $assignment): RedirectResponse
    {
        $this->authorize('returnAsset', $assignment);
        $returned = $this->returnService->returnAsset($assignment, $request->validated(), $request->user());

        if ($request->boolean('redirect_to_asset')) {
            return redirect()->route('assets.show', $returned->asset_id)->with('success', 'Pengembalian aset berhasil dicatat.');
        }

        return redirect()->route('asset-assignments.index')->with('success', 'Pengembalian aset berhasil dicatat.');
    }
}
