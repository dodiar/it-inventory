<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use App\Services\Master\DepartmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentWebController extends Controller
{
    public function __construct(private readonly DepartmentService $departmentService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Department::class);
            $query = Department::onlyTrashed()->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Department::class);
            $query = Department::query()->orderBy('name');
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
            $editing = Department::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('departments.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Department::class);
        $this->departmentService->create($request->validated(), $request->user());

        return redirect()->route('departments.index')->with('success', 'Departemen berhasil dibuat.');
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);
        $this->departmentService->update($department, $request->validated(), $request->user());

        return redirect()->route('departments.index')->with('success', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);
        $this->departmentService->trash($department, $request->user());

        return redirect()->route('departments.index')->with('success', 'Departemen dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $department = Department::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $department);
        $this->departmentService->restore($id, $request->user());

        return redirect()->route('departments.index', ['trash' => 1])->with('success', 'Departemen berhasil dipulihkan.');
    }
}
