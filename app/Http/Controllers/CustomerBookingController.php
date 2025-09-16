<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerBookingController extends Controller
{
    // Step 1: Start Page
    public function index()
    {
        return view('customers-booking.dashboard'); // your welcome page
    }
}
