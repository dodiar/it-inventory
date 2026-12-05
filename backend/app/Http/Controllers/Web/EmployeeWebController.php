<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Services\Master\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeWebController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService) {}

    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', Employee::class);
            $query = Employee::onlyTrashed()->with(['department', 'homeLocation'])->latest('deleted_at');
        } else {
            $this->authorize('viewAny', Employee::class);
            $query = Employee::query()->with(['department', 'homeLocation'])->orderBy('name');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = Employee::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('employees.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'departments' => Department::query()
                ->where(function ($q) use ($editing): void {
                    $q->where('is_active', true);
                    if ($editing?->department_id) {
                        $q->orWhere('id', $editing->department_id);
                    }
                })
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(function ($q) use ($editing): void {
                    $q->where('is_active', true);
                    if ($editing?->home_location_id) {
                        $q->orWhere('id', $editing->home_location_id);
                    }
                })
                ->orderBy('name')
                ->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $this->authorize('create', Employee::class);
        $this->employeeService->create($request->validated(), $request->user());

        return redirect()->route('employees.index')->with('success', 'Pegawai berhasil dibuat.');
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);
        $this->employeeService->update($employee, $request->validated(), $request->user());

        return redirect()->route('employees.index')->with('success', 'Pegawai berhasil diperbarui.');
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);
        $this->employeeService->trash($employee, $request->user());

        return redirect()->route('employees.index')->with('success', 'Pegawai dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $employee);
        $this->employeeService->restore($id, $request->user());

        return redirect()->route('employees.index', ['trash' => 1])->with('success', 'Pegawai berhasil dipulihkan.');
    }
}
