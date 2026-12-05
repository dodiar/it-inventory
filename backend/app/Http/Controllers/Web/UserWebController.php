<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Master\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserWebController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role?->code === 'ADMIN', 403);
        $isTrash = $request->boolean('trash');

        if ($isTrash) {
            $this->authorize('viewTrashed', User::class);
            $query = User::onlyTrashed()->with('role')->latest('deleted_at');
        } else {
            $this->authorize('viewAny', User::class);
            $query = User::query()->with('role')->orderBy('name');
        }

        if ($request->filled('search')) {
            $search = addcslashes($request->string('search')->toString(), '%_\\');
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $editing = null;
        if (! $isTrash && $request->filled('edit')) {
            $editing = User::query()->findOrFail($request->integer('edit'));
            $this->authorize('update', $editing);
        }

        return view('users.index', [
            'rows' => $query->paginate(15)->withQueryString(),
            'roles' => Role::query()->orderBy('name')->get(),
            'isTrash' => $isTrash,
            'editing' => $editing,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $this->userService->create($request->validated(), $request->user());

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dibuat.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $this->userService->update($user, $request->validated(), $request->user());

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        $this->userService->trash($user, $request->user());

        return redirect()->route('users.index')->with('success', 'Pengguna dipindahkan ke Trash.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $user);
        $this->userService->restore($id, $request->user());

        return redirect()->route('users.index', ['trash' => 1])->with('success', 'Pengguna berhasil dipulihkan.');
    }
}
