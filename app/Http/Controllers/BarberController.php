<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Location;
use App\Models\Title;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            'location_select' => ['nullable', 'string'],
        ]);

        $query = Barber::query()->with('user');
        $search = $validated['search'] ?? '';
        $selected_location = $validated['location_select'] ?? '';

        if (! empty($search)) {
            $query->whereHas('user', function ($query) use ($search) {
                    $query->where('name', 'LIKE', "%$search%");
                });
        }

        if (! empty($selected_location)) {
            $query->whereHas('user', function ($query) use ($selected_location) {
                $query->whereHas('locations', function ($query) use ($selected_location) {
                    $query->where('locations.id', (int)$selected_location);
                });
            });
        }

        $barbers = $query->latest()
            ->paginate(12)
            ->appends(['search' => $search, 'location_select' => $selected_location]);

        // Get all locations.
        $locations = Location::all();

        return view('barbers.index', compact('barbers', 'locations', 'search', 'selected_location'));
    }

    /**
     * Display a barber's information
     */
    public function show(Barber $barber): View
    {
        return view('barbers.show', compact(['barber']));
    }

    /**
     * Show the form for creating a new barber.
     */
    public function create(): View
    {
        $locations = Location::with('services')->get();
        $titles = Title::all();

        return view('barbers.create', compact(['locations', 'titles']));
    }

    /**
     * Store a newly created barber in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:10|unique:users',
            'date_started' => 'required|string',
            'status' => 'required|boolean',
            'title' => 'required|int',
            'password' => 'required|string|min:8|confirmed',
            'location_ids' => 'required|array',
            'location_ids.*' => 'exists:locations,id',
            'specialties_ids' => 'required|array',
            'specialties_ids.*' => 'exists:services,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->locations()->attach($validated['location_ids']);

        $barber = Barber::create([
            'user_id' => $user->id,
            'title_id' => $validated['title'],
            'date_started' => $validated['date_started'],
            'availability' => 'Available',
        ]);

        $barber->services()->attach(array_unique($validated['specialties_ids']));

        return redirect()->route('barbers.index')->with('success', 'Barber user created successfully.');
    }

    /**
     * Show the form for editing the specified barber.
     */
    public function edit(Barber $barber): View
    {
        $locations = Location::all();
        $titles = Title::all();

        $user = User::find($barber->user_id);
        $assignedLocationIds = $user->locations->pluck('id')->toArray();
        $specialties = $barber->services->pluck('id')->toArray();

        return view('barbers.edit', compact('barber', 'titles', 'locations', 'assignedLocationIds', 'specialties'));
    }

    /**
     * Update the specified barber in storage.
     */
    public function update(Request $request, Barber $barber): RedirectResponse
    {
        $user = User::find($barber->user_id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:10|unique:users,phone,' . $user->id,
            'date_started' => 'required|string',
            'status' => 'required|boolean',
            'title' => 'required|int',
            'password' => 'nullable|string|min:8|confirmed',
            'location_ids' => 'required|array',
            'location_ids.*' => 'exists:locations,id',
            'specialties_ids' => 'required|array',
            'specialties_ids.*' => 'exists:services,id',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'date_started' => $validated['date_started'],
            'status' => $validated['status'],
        ]);

        if ($validated['password']) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        $barber->update([
            'title_id' => $validated['title'],
        ]);

        $locationIds = $validated['location_ids'] ?? [];
        $user->locations()->sync($locationIds);

        $specialtiesIds = $validated['specialties_ids'] ?? [];
        $barber->services()->sync($specialtiesIds);

        return redirect()->route('barbers.index')->with('success', 'Barber user updated successfully.');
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
