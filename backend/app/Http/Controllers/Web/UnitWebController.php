<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Unit;
use App\Services\Master\UnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitWebController extends Controller
{
    public function __construct(private readonly UnitService $unitService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Unit::class);
            $query = Unit::onlyTrashed()->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Unit::class);
            $query = Unit::query()->orderBy('name');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = Unit::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('units.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $this->authorize('create', Unit::class);
        $this->unitService->create($request->validated(), $request->user());

        return redirect()->route('units.index')->with('success', 'Satuan berhasil dibuat.');
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        $this->authorize('update', $unit);
        $this->unitService->update($unit, $request->validated(), $request->user());

        return redirect()->route('units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorize('delete', $unit);
        $this->unitService->trash($unit, $request->user());

        return redirect()->route('units.index')->with('success', 'Satuan dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $unit = Unit::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $unit);
        $this->unitService->restore($id, $request->user());

        return redirect()->route('units.index', ['trash' => 1])->with('success', 'Satuan berhasil dipulihkan.');
    }
}
