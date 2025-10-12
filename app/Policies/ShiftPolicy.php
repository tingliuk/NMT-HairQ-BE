<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

/**
 * Policy that governs authorization for viewing and managing {@see Shift} records.
 *
 * Conventions used here:
 * - “Staff” are users who have the `view_staff_schedules` permission (e.g., managers/admins).
 * - “Barbers” are users who hold the `barber` role and are limited to their own shifts.
 */
class ShiftPolicy
{
    /**
     * Determine whether the user can view the schedules index / calendar in general.
     *
     * Staff with `view_staff_schedules` may view all shifts.
     * Users with the `barber` role may view only their own shifts.
     *
     * @param  User  $user  The authenticated user making the request.
     * @return bool  True if the user may access the schedules listing.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_staff_schedules') || $user->hasRole('barber');
    }

    /**
     * Determine whether the user can view a specific shift.
     *
     * Staff with `view_staff_schedules` may view any shift.
     *
     * @param  User   $user         The authenticated user.
     * @param  Shift  $schedule     The shift being viewed.
     * @return bool                 True if the user is allowed to see this shift.
     */
    public function view(User $user, Shift $schedule): bool
    {
        return $user->can('view_staff_schedules') || optional($user->barber)->id === $schedule->barber_id;
    }

    /**
     * Determine whether the user can create shifts.
     *
     * Restricted to managers/admins who hold `manage_schedules`.
     *
     * @param  User  $user  The authenticated user.
     * @return bool  True if the user can create shifts.
     */
    public function create(User $user): bool
    {
        return $user->can('manage_schedules');
    }

    /**
     * Determine whether the user can update shifts.
     *
     * Currently, uses a broad permission check (`manage_schedules`) and does
     * not perform record-level ownership verification.
     *
     *
     * @param  User  $user  The authenticated user.
     * @return bool  True if the user can update shifts.
     */
    public function update(User $user): bool
    {
        return $user->can('manage_schedules');
    }

    /**
     * Determine whether the user can delete shifts.
     *
     * Currently, uses a broad permission check (`manage_schedules`) and does
     * not perform record-level ownership verification.
     *
     * @param  User  $user  The authenticated user.
     * @return bool  True if the user can delete shifts.
     */
    public function delete(User $user): bool
    {
        return $user->can('manage_schedules');
    }
}
