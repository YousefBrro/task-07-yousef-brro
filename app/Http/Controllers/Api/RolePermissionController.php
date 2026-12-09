<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\AssignRoleRequest;
use App\Http\Requests\Role\RolePermissionsRequest;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    use ApiResponse;

    /**
     * List all roles with optional search and permission filter.
     */
    public function indexRoles(Request $request)
    {
        $query = Role::with('permissions')->where('guard_name', 'api');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('permission')) {
            $query->whereHas('permissions', function ($q) use ($request) {
                $q->where('name', $request->permission);
            });
        }

        $roles = $query->get()->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        return $this->successResponse($roles, 'Roles retrieved successfully.');
    }

    /**
     * List all available permissions with optional search and group prefix filter.
     */
    public function indexPermissions(Request $request)
    {
        $query = Permission::where('guard_name', 'api');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Example filter: ?group=appointments returns all appointments.* permissions
        if ($request->filled('group')) {
            $query->where('name', 'like', $request->group . '.%');
        }

        $permissions = $query->orderBy('name')->get(['id', 'name']);

        return $this->successResponse($permissions, 'Permissions retrieved successfully.');
    }

    /**
     * Show permissions assigned to a specific role.
     */
    public function showRolePermissions(Role $role)
    {
        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], 'Role permissions retrieved successfully.');
    }

    /**
     * Create a new role and assign initial permissions.
     */
    public function storeRole(StoreRoleRequest $request)
    {
        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'api',
        ]);

        if ($request->filled('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], 'Role created successfully.', 201);
    }

    /**
     * Update an existing role (protecting the main admin role).
     */
    public function updateRole(UpdateRoleRequest $request, Role $role)
    {
        if ($role->name === 'admin') {
            return $this->errorResponse('The main admin role cannot be modified.', 403);
        }

        if ($request->filled('name')) {
            $role->update(['name' => $request->name]);
        }

        // Replace role permissions with the newly sent list
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], 'Role updated successfully.');
    }

    /**
     * Delete a role (protecting the main admin role).
     */
    public function destroyRole(Role $role)
    {
        if ($role->name === 'admin') {
            return $this->errorResponse('The main admin role cannot be deleted.', 403);
        }

        $role->delete();

        return $this->successResponse(null, 'Role deleted successfully.');
    }

    /**
     * Add extra permissions to an existing role without removing current ones.
     */
    public function givePermissions(RolePermissionsRequest $request, Role $role)
    {
        if ($role->name === 'admin') {
            return $this->errorResponse('The main admin role cannot be modified.', 403);
        }

        $role->givePermissionTo($request->permissions);

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], 'Permissions added to role successfully.');
    }

    /**
     * Revoke specific permissions from an existing role.
     */
    public function revokePermissions(RolePermissionsRequest $request, Role $role)
    {
        if ($role->name === 'admin') {
            return $this->errorResponse('The main admin role cannot be modified.', 403);
        }

        foreach ($request->permissions as $permission) {
            $role->revokePermissionTo($permission);
        }

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], 'Permissions revoked from role successfully.');
    }

    /**
     * Assign a role to a specific user (protecting the primary admin account).
     */
    public function assignRoleToUser(AssignRoleRequest $request, User $user)
    {
        if ($user->email === 'admin@clinic.com') {
            return $this->errorResponse('Cannot change the role of the primary admin account.', 403);
        }

        $user->syncRoles([$request->role]);

        return $this->successResponse([
            'user_id' => $user->id,
            'name' => $user->name,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ], 'Role assigned to user successfully.');
    }
}