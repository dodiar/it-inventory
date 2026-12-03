<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\Master\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Role::class);

        $query = Role::query()->orderBy('code');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return RoleResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $this->authorize('create', Role::class);

        $role = $this->roleService->create($request->validated(), $request->user());

        return response()->json([
            'data' => new RoleResource($role),
            'message' => 'Role berhasil dibuat.',
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        return response()->json([
            'data' => new RoleResource($role),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $updated = $this->roleService->update($role, $request->validated(), $request->user());

        return response()->json([
            'data' => new RoleResource($updated),
            'message' => 'Role berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        $this->roleService->trash($role, $request->user());

        return response()->json([
            'message' => 'Role berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Role::class);

        $roles = Role::onlyTrashed()->latest('deleted_at')->paginate($this->perPage($request));

        return RoleResource::collection($roles)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $role = Role::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $role);

        $restored = $this->roleService->restore($id, $request->user());

        return response()->json([
            'data' => new RoleResource($restored),
            'message' => 'Role berhasil dipulihkan.',
        ]);
    }
}
