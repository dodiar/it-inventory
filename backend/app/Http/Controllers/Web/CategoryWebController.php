<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Master\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryWebController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Category::class);
            $query = Category::onlyTrashed()->with('parent')->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Category::class);
            $query = Category::query()->with('parent')->orderBy('name');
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
            $editing = Category::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('categories.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'parentCategories' => Category::query()
                ->where(function ($q) use ($editing): void {
                    $q->where('is_active', true);
                    if ($editing?->parent_id) {
                        $q->orWhere('id', $editing->parent_id);
                    }
                })
                ->orderBy('name')
                ->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);
        $this->categoryService->create($request->validated(), $request->user());

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dibuat.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $this->categoryService->update($category, $request->validated(), $request->user());

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $this->categoryService->trash($category, $request->user());

        return redirect()->route('categories.index')->with('success', 'Kategori dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $category);
        $this->categoryService->restore($id, $request->user());

        return redirect()->route('categories.index', ['trash' => 1])->with('success', 'Kategori berhasil dipulihkan.');
    }
}
