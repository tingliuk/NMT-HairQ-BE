<?php

namespace App\Observers;

use App\Actions\AssignBarberColour;
use App\Models\Barber;

/**
 * Observer for {@see Barber} model lifecycle events.
 *
 * Responsibilities:
 * - On creation, immediately assign a calendar colour to the new barber by
 *   invoking the {@see AssignBarberColour} action.
 */
class BarberObserver
{
    /**
     * Handle the "created" event for a Barber.
     *
     * @param  Barber  $barber  The newly created barber instance.
     * @return void
     */
    public function created(Barber $barber): void
    {
        app(AssignBarberColour::class)($barber);
    }
}
