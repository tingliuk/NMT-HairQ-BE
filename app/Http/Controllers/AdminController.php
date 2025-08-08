<?php

namespace App\Http\Controllers;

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
        return view('admins.create');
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
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => true,
        ]);

        $user->assignRole($validated['role']);

        return redirect()->route('admins.index')->with('success', 'Admin user created successfully.');
    }

    /**
     * Show the form for editing the specified admin.
     */
    public function edit(User $admin)
    {
        return view('admins.edit', compact('admin'));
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
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $admin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $admin->syncRoles([$validated['role']]);

        if ($validated['password']) {
            $admin->update(['password' => Hash::make($validated['password'])]);
        }

        return redirect()->route('admins.index')->with('success', 'Admin user updated successfully.');
    }

    /**
     * Remove the specified admin from storage.
     */
    public function destroy(User $admin)
    {
        // Prevent users from deleting themselves
        if ($admin->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }
        
        $admin->delete();

        return redirect()->route('admins.index')->with('success', 'Admin user deleted successfully.');
    }

    /**
     * Toggle the status of the specified admin.
     */
    public function toggleStatus(User $admin)
    {
        // Prevent users from deactivating themselves
        if ($admin->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
        }
        
        $admin->update(['status' => ! $admin->status]);
        $status = $admin->status ? 'activated' : 'deactivated';
        
        return redirect()->route('admins.index')->with('success', "Admin user {$status} successfully.");
    }
}
