<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_staff_schedules') || $user->hasRole('barber');
    }

    public function view(User $user, Shift $schedule): bool
    {
        return $user->can('view_staff_schedules') || optional($user->barber)->id === $schedule->barber_id;
    }

    public function create(User $user): bool
    {
        return $user->can('manage_schedules');
    }
    public function update(User $user): bool
    {
        return $user->can('manage_schedules');
    }

    public function delete(User $user): bool
    {
        return $user->can('manage_schedules');
    }
}
