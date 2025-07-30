<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    // Admin Management Methods (Super Admin only)
    public function adminIndex()
    {
        $this->authorize('manage-admins');
        
        $admins = User::whereIn('role', ['admin', 'super admin'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('admin.index', compact('admins'));
    }

    public function adminCreate()
    {
        $this->authorize('manage-admins');

        return view('admin.create');
    }

    public function adminStore(Request $request)
    {
        $this->authorize('manage-admins');
        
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
        ]);

        return redirect()->route('admin.index')->with('success', 'Admin user created successfully.');
    }

    public function adminEdit(User $admin)
    {
        $this->authorize('manage-admins');

        return view('admin.edit', compact('admin'));
    }

    public function adminUpdate(Request $request, User $admin)
    {
        $this->authorize('manage-admins');
        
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

    public function adminDestroy(User $admin)
    {
        $this->authorize('manage-admins');
        
        if ($admin->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $admin->delete();

        return redirect()->route('admin.index')->with('success', 'Admin user deleted successfully.');
    }

    public function adminToggleStatus(User $admin)
    {
        $this->authorize('manage-admins');
        
        if ($admin->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
        }

        $admin->update(['status' => ! $admin->status]);
        $status = $admin->status ? 'activated' : 'deactivated';
        
        return redirect()->route('admin.index')->with('success', "Admin user {$status} successfully.");
    }
}
