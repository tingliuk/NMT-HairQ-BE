<?php

namespace App\Observers;

use App\Actions\AssignBarberColour;
use App\Models\Barber;

class BarberObserver
{
    public function created(Barber $barber): void
    {
        app(AssignBarberColour::class)($barber);
    }
}
