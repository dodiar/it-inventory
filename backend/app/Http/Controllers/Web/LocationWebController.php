<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\Master\LocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationWebController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Location::class);
            $query = Location::onlyTrashed()->with('parent')->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Location::class);
            $query = Location::query()->with('parent')->orderBy('name');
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
            $editing = Location::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('locations.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'locations' => Location::query()->orderBy('name')->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $this->authorize('create', Location::class);
        $this->locationService->create($request->validated(), $request->user());

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil dibuat.');
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);
        $this->locationService->update($location, $request->validated(), $request->user());

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);
        $this->locationService->trash($location, $request->user());

        return redirect()->route('locations.index')->with('success', 'Lokasi dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $location = Location::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $location);
        $this->locationService->restore($id, $request->user());

        return redirect()->route('locations.index', ['trash' => 1])->with('success', 'Lokasi berhasil dipulihkan.');
    }
}
