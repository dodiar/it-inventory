<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\Master\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Employee::class);

        $query = Employee::query()
            ->with(['department', 'homeLocation', 'user'])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('home_location_id')) {
            $query->where('home_location_id', $request->integer('home_location_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return EmployeeResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $this->authorize('create', Employee::class);

        $employee = $this->employeeService->create($request->validated(), $request->user());

        return response()->json([
            'data' => new EmployeeResource($employee),
            'message' => 'Pegawai berhasil dibuat.',
        ], 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        $this->authorize('view', $employee);

        return response()->json([
            'data' => new EmployeeResource($employee->load(['department', 'homeLocation', 'user'])),
            'message' => 'OK',
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): JsonResponse
    {
        $this->authorize('update', $employee);

        $updated = $this->employeeService->update($employee, $request->validated(), $request->user());

        return response()->json([
            'data' => new EmployeeResource($updated),
            'message' => 'Pegawai berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Employee $employee): JsonResponse
    {
        $this->authorize('delete', $employee);

        $this->employeeService->trash($employee, $request->user());

        return response()->json([
            'message' => 'Pegawai berhasil dipindahkan ke Trash.',
        ]);
    }

    public function trash(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTrashed', Employee::class);

        $employees = Employee::onlyTrashed()
            ->with(['department', 'homeLocation', 'user'])
            ->latest('deleted_at')
            ->paginate($this->perPage($request));

        return EmployeeResource::collection($employees)->additional(['message' => 'OK']);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $employee);

        $restored = $this->employeeService->restore($id, $request->user());

        return response()->json([
            'data' => new EmployeeResource($restored),
            'message' => 'Pegawai berhasil dipulihkan.',
        ]);
    }
}
