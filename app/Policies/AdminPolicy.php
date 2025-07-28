<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $admin): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $admin): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $admin): bool
    {
        return $user->isSuperAdmin() && $user->id !== $admin->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $admin): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $admin): bool
    {
        return $user->isSuperAdmin() && $user->id !== $admin->id;
    }

    /**
     * Determine whether the user can manage admins.
     */
    public function manageAdmins(User $user): bool
    {
        return $user->isSuperAdmin();
    }

     /**
     * Determine whether the user can toggle status.
     */
    public function toggleStatus(User $user, User $admin): bool
    {
        return $user->isSuperAdmin() && $user->id !== $admin->id;
    }
}
