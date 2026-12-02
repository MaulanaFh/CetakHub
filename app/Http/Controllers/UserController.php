<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\ManageUserRequest;
use App\Http\Requests\UserIndexRequest;
use App\Models\User;
use App\Services\UserManagement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(UserIndexRequest $request): View
    {
        $roles = $request->user()->assignedRole()->manageableRoles();
        $filters = $request->validated();
        $query = User::query();

        if ($request->user()->assignedRole() !== Role::Owner) {
            $query->whereIn('role', $roles);
        }

        if (isset($filters['q'])) {
            $keyword = '%'.$filters['q'].'%';
            $query->where(fn (Builder $query) => $query->whereLike('name', $keyword)->orWhereLike('email', $keyword));
        }

        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $users = $query->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('users.index', compact('users', 'roles', 'filters'));
    }

    public function create(Request $request): View
    {
        return view('users.form', [
            'account' => new User,
            'roles' => $request->user()->assignedRole()->manageableRoles(),
        ]);
    }

    public function store(ManageUserRequest $request, UserManagement $accounts): RedirectResponse
    {
        $user = $accounts->create($request->user(), $request->validated());

        return to_route('users.show', $user)->with('success', 'Akun berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        return view('users.show', ['account' => $user]);
    }

    public function edit(Request $request, User $user): View
    {
        return view('users.form', [
            'account' => $user,
            'roles' => $request->user()->assignedRole()->manageableRoles(),
        ]);
    }

    public function update(ManageUserRequest $request, User $user, UserManagement $accounts): RedirectResponse
    {
        $user = $accounts->update($request->user(), $user, $request->validated());

        return to_route('users.show', $user)->with('success', 'Akun berhasil diperbarui.');
    }

    public function updateStatus(Request $request, User $user, UserManagement $accounts): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $user = $accounts->update($request->user(), $user, $validated);

        return to_route('users.show', $user)->with('success', 'Status akun berhasil diperbarui.');
    }
}
