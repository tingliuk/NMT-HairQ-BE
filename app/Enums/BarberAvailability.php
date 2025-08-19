<?php

namespace App\Enums;

enum BarberAvailability: string
{
    case AVAILABLE = 'Available';
    case BUSY = 'Busy';
    case SICK_LEAVE = 'Sick Leave';
    case OFF_DAY = 'Off Day';
}
