<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $barbers = Barber::query()
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->orderBy('users.name')
            ->get([
                'barbers.id',
                'users.name as name',
            ]);
        $selectedBarberId = request()->integer('barber_id') ?: optional($barbers->first())->id;

        return view('schedules.index', compact('barbers', 'selectedBarberId'));
    }
}
