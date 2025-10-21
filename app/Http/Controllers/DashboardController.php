<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    /**
     * Display the authenticated user's dashboard.
     * This is shown after login and redirects based on user role.
     */
    public function index()
    {
        return view('dashboard');
    }
}
