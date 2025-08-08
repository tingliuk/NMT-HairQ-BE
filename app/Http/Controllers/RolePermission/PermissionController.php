<?php

namespace App\Http\Controllers\RolePermission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage_roles_permissions');
    }

    /**
     * Display the permissions management section.
     */
    public function index()
    {
        $permissions = Permission::all();
        $roles = Role::with('permissions')->get();
        
        return view('permission.index', compact('permissions', 'roles'));
    }

    /**
     * Show the form for creating a new permission.
     */
    public function create()
    {
        return view('permission.create');
    }

    /**
     * Store a newly created permission.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
        ]);

        $validated['guard_name'] = 'web';

        Permission::create($validated);

        return redirect()->route('permission.index')
            ->with('success', 'Permission created successfully.');
    }

    /**
     * Show the form for editing the specified permission.
     */
    public function edit(Permission $permission)
    {
        return view('permission.edit', compact('permission'));
    }

    /**
     * Update the specified permission.
     */
    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name,' . $permission->id,
        ]);

        $validated['guard_name'] = 'web';

        $permission->update($validated);

        return redirect()->route('permission.index')
            ->with('success', 'Permission updated successfully.');
    }

    /**
     * Remove the specified permission.
     */
    public function destroy(Permission $permission)
    {
        // Prevent deletion of system permissions
        $systemPermissions = [
            'manage_admins', 'manage_barbers', 'manage_customers', 'view_users',
            'view_dashboard', 'manage_roles_permissions', 'view_my_schedule',
            'view_staff_schedules', 'manage_schedules', 'view_queues', 'manage_queues',
        ];

        if (in_array($permission->name, $systemPermissions)) {
            return redirect()->route('permission.index')
                ->with('error', 'System permissions cannot be deleted.');
        }

        $permission->delete();

        return redirect()->route('permission.index')
            ->with('success', 'Permission deleted successfully.');
    }
}
