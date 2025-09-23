<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('permission:manage_admins');
    }

    /**
     * Display a listing of admin users.
     */
    public function index()
    {
        $admins = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'super admin']);
        })->orderBy('created_at', 'desc')->get();
            
        return view('admins.index', compact('admins'));
    }

    /**
     * Show the form for creating a new admin.
     */
    public function create()
    {
        $locations = Location::where('status', 'active')->orderBy('name')->get();

        return view('admins.create', compact('locations'));
    }

    /**
     * Store a newly created admin in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:admin,super admin',
            'status' => 'required|boolean',
            'password' => 'required|string|min:8|confirmed',
            'location_ids' => 'nullable|array',
            'location_ids.*' => 'exists:locations,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
        ]);

        $user->assignRole($validated['role']);

        if (! empty($validated['location_ids'])) {
            $user->locations()->attach($validated['location_ids']);
        }

        return redirect()->route('admins.index')->with('success', 'Admin user created successfully.');
    }

    /**
     * Show the form for editing the specified admin.
     */
    public function edit(User $admin)
    {
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $assignedLocationIds = $admin->locations->pluck('id')->toArray();

        return view('admins.edit', compact('admin', 'locations', 'assignedLocationIds'));
    }

    /**
     * Update the specified admin in storage.
     */
    public function update(Request $request, User $admin)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $admin->id,
            'role' => 'required|in:admin,super admin',
            'status' => 'required|boolean',
            'password' => 'nullable|string|min:8|confirmed',
            'location_ids' => 'nullable|array',
            'location_ids.*' => 'exists:locations,id',
        ]);

        if ($admin->id === auth()->id()) {
            return back()->withErrors(['status' => 'You cannot change your own account status.']);
        }

        $admin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'status' => $validated['status'],
        ]);

        $admin->syncRoles([$validated['role']]);

        if ($validated['password']) {
            $admin->update(['password' => Hash::make($validated['password'])]);
        }

        $locationIds = $validated['location_ids'] ?? [];
        $admin->locations()->sync($locationIds);

        return redirect()->route('admins.index')->with('success', 'Admin user updated successfully.');
    }

    /**
     * Show the form for deleting an admin with location reassignment.
     */
    public function showDeleteWithReassignment(User $admin)
    {
        // Only super admins can access this
        if (! auth()->user()->hasRole('super admin')) {
            abort(403, 'Only super admins can delete admin users.');
        }

        // Prevent users from deleting themselves
        if ($admin->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // Ensure the admin is not a super admin
        if ($admin->hasRole('super admin')) {
            return back()->withErrors(['error' => 'Super admins cannot be deleted.']);
        }

        // Get the admin's current locations
        $adminLocations = $admin->locations;

        // Get other available admins for reassignment (excluding the current admin)
        $availableAdmins = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'super admin']);
        })
        ->where('id', '!=', $admin->id)
        ->where('status', true)
        ->orderBy('name')
        ->get();

        // Prevent deletion if no other admins available for reassignment
        if ($availableAdmins->count() === 0) {
            return back()->withErrors(['error' => 'Cannot delete admin. No other admins available for location reassignment.']);
        }

        return view('admins.delete-with-reassignment', compact('admin', 'adminLocations', 'availableAdmins'));
    }

    /**
     * Remove the specified admin from storage.
     */
    public function destroy(Request $request, User $admin)
    {
        // Only super admins can delete admins
        if (! auth()->user()->hasRole('super admin')) {
            abort(403, 'Only super admins can delete admin users.');
        }

        // Prevent users from deleting themselves
        if ($admin->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // Validate reassignment data
        $validated = $request->validate([
            'reassignments' => 'required|array',
            'reassignments.*' => 'required|exists:users,id',
            'confirm_deletion' => 'required|accepted',
        ]);

        // Use database transaction for data integrity
        \DB::beginTransaction();
        
        try {
            $adminLocations = $admin->locations;
            
            // Process reassignments
            foreach ($adminLocations as $location) {
                $locationId = $location->id;
                $newAdminId = $validated['reassignments'][$locationId] ?? null;
                
                if ($newAdminId) {
                    $admin->locations()->detach($locationId);
                    
                    $newAdmin = User::find($newAdminId);
                    $newAdmin->locations()->attach($locationId);
                }
            }

            $admin->locations()->detach();
            $admin->syncRoles([]);
            $admin->delete();

            \DB::commit();

            return redirect()->route('admins.index')
                ->with('success', 'Admin deleted successfully. Locations have been reassigned.');

        } catch (\Exception $e) {
            \DB::rollback();
            
            return back()->withErrors(['error' => 'Failed to delete admin. Please try again.']);
        }
    }
}
