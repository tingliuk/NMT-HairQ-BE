<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Location;

class BarberController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage_barbers');
    }

    /**
     * Display all barbers
     */
    public function index()
    {
        $barbers = Barber::paginate(12);
        $locations = Location::all();

        // Map availability status to colors.
        foreach ($barbers as $barber) {
            $availability = $barber->availability;
            $availability_color = 'text-green-600';

            if ($availability == 'Sick Leave') {
                $availability_color = 'text-lemon';
            } elseif ($availability == 'Off Day') {
                $availability_color = 'text-blueberry';
            } elseif ($availability == 'Busy') {
                $availability_color = 'text-red-500';
            }

            $barber['availability_color'] = $availability_color;
        }

        return view('barbers.index', compact('barbers', 'locations'));
    }
}
