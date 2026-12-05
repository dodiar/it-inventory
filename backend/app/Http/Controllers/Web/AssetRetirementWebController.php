<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAssetRetirementRequest;
use App\Models\Asset;
use App\Models\AssetRetirement;
use App\Services\Assets\AssetRetirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetRetirementWebController extends Controller
{
    public function __construct(private readonly AssetRetirementService $retirementService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', AssetRetirement::class);

        $query = AssetRetirement::query()
            ->with([
                'asset' => fn ($q) => $q->withTrashed(),
                'approvedBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('effective_at')
            ->latest('id');

        if ($request->filled('retirement_type')) {
            $query->where('retirement_type', $request->string('retirement_type')->toString());
        }

        return view('asset-retirements.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'availableAssets' => Asset::query()->with('item')->where('status', 'AVAILABLE')->orderBy('asset_tag')->get(),
        ]);
    }

    public function store(StoreAssetRetirementRequest $request): RedirectResponse
    {
        $this->authorize('create', AssetRetirement::class);
        $retirement = $this->retirementService->retire($request->validated(), $request->user());

        if ($request->boolean('redirect_to_asset')) {
            return redirect()->route('assets.show', $retirement->asset_id)->with('success', 'Retirement aset berhasil dicatat.');
        }

        return redirect()->route('asset-retirements.index')->with('success', 'Retirement aset berhasil dicatat.');
    }
}
