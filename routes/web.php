<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BarberController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RolePermission\PermissionController;
use App\Http\Controllers\RolePermission\RoleController;
use App\Http\Controllers\RolePermission\RolePermissionController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth', 'verified')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Location Management Routes (Admin & Super Admin only)
    Route::middleware('permission:manage_locations')->group(function () {
        Route::resource('locations', LocationController::class);
    });

    // Admin Management Routes (Super Admin only)
    Route::middleware('permission:manage_admins')->group(function () {
        Route::resource('admins', AdminController::class);
        Route::get('/admins/{admin}/delete-with-reassignment', [AdminController::class, 'showDeleteWithReassignment'])->name('admins.delete-with-reassignment');
    });

    // Barber Management Routes
    Route::middleware('permission:manage_barbers')->group(function () {
        Route::resource('barbers', BarberController::class);
    });

    // Role & Permission Management Routes (Super Admin only)
    Route::middleware('permission:manage_roles_permissions')->group(function () {
        // Overview
        Route::get('/role-permission', [RolePermissionController::class, 'index'])->name('role-permission.index');

        // User role management
        Route::get('/role-permission/user-roles', [RolePermissionController::class, 'userRoles'])->name('role-permission.user-roles');
        Route::put('/role-permission/user-roles/{user}', [RolePermissionController::class, 'updateUserRoles'])->name('role-permission.update-user-roles');

        // User permission management
        Route::get('/role-permission/user-permissions', [RolePermissionController::class, 'userPermissions'])->name('role-permission.user-permissions');
        Route::put('/role-permission/user-permissions/{user}', [RolePermissionController::class, 'updateUserPermissions'])->name('role-permission.update-user-permissions');

        // Roles
        Route::get('/roles', [RoleController::class, 'index'])->name('role.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('role.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('role.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('role.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('role.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('role.destroy');

        // Permissions
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permission.index');
        Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permission.create');
        Route::post('/permissions', [PermissionController::class, 'store'])->name('permission.store');
        Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permission.edit');
        Route::put('/permissions/{permission}', [PermissionController::class, 'update'])->name('permission.update');
        Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permission.destroy');

        // Replace this routes after creating separate permission to edit
        // Schedules
        Route::get('/schedules', [ShiftController::class, 'index'])->name('schedule.index');
        Route::get('/schedules/feed', [ShiftController::class, 'feed'])->name('schedule.feed');

        Route::get('/schedules/create', [ShiftController::class, 'create'])->name('schedule.create');
        Route::post('/schedules', [ShiftController::class, 'store'])->name('schedule.store');

        Route::get('/schedules/{schedule}', [ShiftController::class, 'show'])->name('schedule.show');
        Route::get('/schedules/{schedule}/edit', [ShiftController::class, 'edit'])->name('schedule.edit');
        Route::put('/schedules/{schedule}', [ShiftController::class, 'update'])->name('schedule.update');

        Route::get('/locations/{location}/barbers', [ShiftController::class, 'barbersForLocation'])->name('locations.barbers');

        Route::get('/resources/barbers', [ShiftController::class, 'resourceBarbers'])
            ->name('resources.barbers');
    });
});

require __DIR__.'/auth.php';
