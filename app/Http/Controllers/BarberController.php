<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarberController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage_barbers');
    }

    /**
     * Display all barbers
     */
    public function index(Request $request): View
    {
        // Validate user input.
        $validated = $request->validate([
            'search' => ['nullable', 'string'],
        ]);

        $query = Barber::query()->with('user');
        $search = $validated['search'] ?? '';

        if (! empty($search)) {
            $query = Barber::query()
                ->whereHas('user', function ($query) use ($search) {
                    $query->whereAny(['name', 'email'], 'LIKE', "%$search%");
                })
                ->with('user');
        }

        $barbers = $query->latest()
            ->paginate(12)
            ->appends(['search' => $search]);

        // Get all locations.
        $locations = Location::all();

        return view('barbers.index', compact('barbers', 'locations', 'search'));
    }

    /**
     * Display a barber's information
     */
    public function show(Barber $barber): View
    {
        return view('barbers.show', compact(['barber']));
    }

    /**
     * Delete a barber
     */
    public function destroy(Barber $barber): RedirectResponse
    {
        $barber->delete();

        return redirect()->route('barbers.index')->with('success', 'Barber deleted successfully.');
    }
}
