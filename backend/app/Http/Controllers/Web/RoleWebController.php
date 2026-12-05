<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Services\Master\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleWebController extends Controller
{
    public function __construct(private readonly RoleService $roleService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->code === 'ADMIN', 403);
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Role::class);
            $query = Role::onlyTrashed()->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Role::class);
            $query = Role::query()->orderBy('name');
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
            $editing = Role::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('roles.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize('create', Role::class);
        $this->roleService->create($request->validated(), $request->user());

        return redirect()->route('roles.index')->with('success', 'Role berhasil dibuat.');
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);
        $this->roleService->update($role, $request->validated(), $request->user());

        return redirect()->route('roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);
        $this->roleService->trash($role, $request->user());

        return redirect()->route('roles.index')->with('success', 'Role dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $role = Role::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $role);
        $this->roleService->restore($id, $request->user());

        return redirect()->route('roles.index', ['trash' => 1])->with('success', 'Role berhasil dipulihkan.');
    }
}
