<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->authorizeResource(User::class, 'admin');
    }

    /**
     * Display a listing of admin users.
     */
    public function index()
    {
        $admins = User::whereIn('role', ['admin', 'super admin'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('admin.index', compact('admins'));
    }

    /**
     * Show the form for creating a new admin.
     */
    public function create()
    {
        return view('admin.create');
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

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'status' => true,
        ]);

        return redirect()->route('admin.index')->with('success', 'Admin user created successfully.');
    }

    /**
     * Show the form for editing the specified admin.
     */
    public function edit(User $admin)
    {
        return view('admin.edit', compact('admin'));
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
            'role' => $validated['role'],
        ]);

        if ($validated['password']) {
            $admin->update(['password' => Hash::make($validated['password'])]);
        }

        return redirect()->route('admin.index')->with('success', 'Admin user updated successfully.');
    }

    /**
     * Remove the specified admin from storage.
     */
    public function destroy(User $admin)
    {
        if ($admin->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $admin->delete();
        return redirect()->route('admin.index')->with('success', 'Admin user deleted successfully.');
    }

    /**
     * Toggle the status of the specified admin.
     */
    public function toggleStatus(User $admin)
    {
        if ($admin->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
        }

        $admin->update(['status' => !$admin->status]);
        $status = $admin->status ? 'activated' : 'deactivated';
        
        return redirect()->route('admin.index')->with('success', "Admin user {$status} successfully.");
    }
}
