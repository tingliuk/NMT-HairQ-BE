<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can manage admins.
     */
    public function manageAdmins(User $user): bool
    {
        return $user->isSuperAdmin() && $user->isActive();
    }

    /**
     * Determine whether the user can toggle status.
     */
    public function toggleStatus(User $user, User $admin): bool
    {
        return $user->isSuperAdmin() && $user->id !== $admin->id;
    }
}
