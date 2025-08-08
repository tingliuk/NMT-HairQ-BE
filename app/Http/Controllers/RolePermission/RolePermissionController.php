<?php

namespace App\Http\Controllers\RolePermission;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage_roles_permissions');
    }

    /**
     * Display user overview.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $users = User::with('roles')
                 ->when($search, function ($q) use ($search) {
                     $q->where('name', 'like', '%{$search}%')
                       ->orWhere('email', 'like', '%{$search}%');
                 })
                 ->get();

        return view('role-permission.index', compact('users', 'search'));
    }

    /**
    * Show user role management.
    */
    public function userRoles(Request $request)
    {
        $roles = Role::all();
        
        $request->validate([
            'user' => 'required|integer|exists:users,id',
        ]);
        
        $selectedUser = User::find($request->user);
        
        return view('role-permission.user-roles', compact('roles', 'selectedUser'));
    }

    /**
     * Update user roles.
     */
    public function updateUserRoles(Request $request, User $user)
    {
        // Debug: Log the request data
        \Log::info('Update User Roles Request', [
            'user_id' => $user->id,
            'request_data' => $request->all(),
        ]);

        $validated = $request->validate([
            'roles' => 'array',
            'roles.*' => 'exists:roles,id',
        ]);

        if (isset($validated['roles'])) {
            $roleNames = Role::whereIn('id', $validated['roles'])->pluck('name')->toArray();
            $user->syncRoles($roleNames);
        } else {
            $user->syncRoles([]);
        }

        return redirect()->route('role-permission.user-roles', ['user' => $user->id])
            ->with('success', 'User roles updated successfully.');
    }

    /**
     * Show user permission management.
     */
    public function userPermissions(Request $request)
    {
        $permissions = Permission::all();
    
        $request->validate([
            'user' => 'required|integer|exists:users,id',
        ]);
        
        $selectedUser = User::find($request->user);
        $directPermissions = $selectedUser->getDirectPermissions();
        
        return view('role-permission.user-permissions', compact('permissions', 'selectedUser', 'directPermissions'));
    }

    /**
     * Update user permissions.
     */
    public function updateUserPermissions(Request $request, User $user)
    {
        $validated = $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if (isset($validated['permissions'])) {
            $permissionNames = Permission::whereIn('id', $validated['permissions'])->pluck('name')->toArray();
            $user->syncPermissions($permissionNames);
        } else {
            $user->syncPermissions([]);
        }

        return redirect()->route('role-permission.user-permissions', ['user' => $user->id])
            ->with('success', 'User permissions updated successfully.');
    }
}
