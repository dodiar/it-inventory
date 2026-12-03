<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use App\Services\Master\DepartmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepartmentController extends Controller
{
    public function __construct(private readonly DepartmentService $departmentService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Department::class);

        $query = Department::query()->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return DepartmentResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $this->authorize('create', Department::class);

        $department = $this->departmentService->create($request->validated(), $request->user());

        return response()->json([
            'data' => new DepartmentResource($department),
            'message' => 'Departemen berhasil dibuat.',
        ], 201);
    }

    public function show(Department $department): JsonResponse
    {
        $this->authorize('view', $department);

        return response()->json([
            'data' => new DepartmentResource($department),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): JsonResponse
    {
        $this->authorize('update', $department);

        $updated = $this->departmentService->update($department, $request->validated(), $request->user());

        return response()->json([
            'data' => new DepartmentResource($updated),
            'message' => 'Departemen berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Department $department): JsonResponse
    {
        $this->authorize('delete', $department);

        $this->departmentService->trash($department, $request->user());

        return response()->json([
            'message' => 'Departemen berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Department::class);

        $departments = Department::onlyTrashed()->latest('deleted_at')->paginate($this->perPage($request));

        return DepartmentResource::collection($departments)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $department = Department::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $department);

        $restored = $this->departmentService->restore($id, $request->user());

        return response()->json([
            'data' => new DepartmentResource($restored),
            'message' => 'Departemen berhasil dipulihkan.',
        ]);
    }
}
