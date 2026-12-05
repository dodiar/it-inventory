<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Services\Master\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemWebController extends Controller
{
    public function __construct(private readonly ItemService $itemService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Item::class);
            $query = Item::onlyTrashed()->with(['category', 'unit'])->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Item::class);
            $query = Item::query()->with(['category', 'unit'])->orderBy('name');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('tracking_mode')) {
            $query->where('tracking_mode', $request->string('tracking_mode')->toString());
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = Item::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('items.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'activeCategories' => Category::query()
                ->where(function ($q) use ($editing): void {
                    $q->where('is_active', true);
                    if ($editing?->category_id) {
                        $q->orWhere('id', $editing->category_id);
                    }
                })
                ->orderBy('name')
                ->get(),
            'units' => Unit::query()
                ->where(function ($q) use ($editing): void {
                    $q->where('is_active', true);
                    if ($editing?->unit_id) {
                        $q->orWhere('id', $editing->unit_id);
                    }
                })
                ->orderBy('name')
                ->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $this->authorize('create', Item::class);
        $this->itemService->create($request->validated(), $request->user());

        return redirect()->route('items.index')->with('success', 'Barang berhasil dibuat.');
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $this->authorize('update', $item);
        $this->itemService->update($item, $request->validated(), $request->user());

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        $this->authorize('delete', $item);
        $this->itemService->trash($item, $request->user());

        return redirect()->route('items.index')->with('success', 'Barang dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $item = Item::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $item);
        $this->itemService->restore($id, $request->user());

        return redirect()->route('items.index', ['trash' => 1])->with('success', 'Barang berhasil dipulihkan.');
    }
}
