<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Audit;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()->withCount('users', 'permissions')->orderBy('id')->get();

        return view('admin.roles.index', ['roles' => $roles, 'total' => count(Permissions::keys())]);
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', ['role' => $role->load('permissions'), 'groups' => Permissions::groups(), 'granted' => $role->permissions->pluck('key')->all(), 'locked' => $role->isSuperAdmin()]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->isSuperAdmin(), 422, 'The super admin role always has every permission.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['string'],
        ]);

        $keys = array_values(array_intersect($data['permissions'] ?? [], Permissions::keys()));
        $before = $role->permissions->pluck('key')->sort()->values()->all();
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $role->permissions()->sync(Permission::query()->whereIn('key', $keys)->pluck('id'));
        $after = collect($keys)->sort()->values()->all();

        Audit::record('update', $role, "Changed permissions of role {$role->name}", ['permissions' => $before], ['permissions' => $after]);

        return redirect()->route('roles.index')->with('success', "Permissions for {$role->name} saved. People with this role see the change on their next page.");
    }
}
