<?php

namespace App\Http\Controllers;

use App\Enums\BarberAvailability;
use App\Enums\BarberTitles;
use App\Models\Barber;
use App\Models\Location;
use App\Models\Service;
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
                $query->where('name', 'LIKE', "%{$search}%");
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
        $titles = BarberTitles::cases();
        $services = Service::all();

        return view('barbers.create', compact(['locations', 'titles', 'services']));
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
            'barber_since' => 'required|string|before_or_equal:now',
            'status' => 'required|boolean',
            'title' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
            'location_ids' => 'required|array',
            'location_ids.*' => 'exists:locations,id',
            'services_ids' => 'required|array',
            'services_ids.*' => 'exists:services,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole('barber');
        $user->locations()->attach($validated['location_ids']);

        $barber = Barber::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'barber_since' => $validated['barber_since'],
            'availability' => BarberAvailability::AVAILABLE->value,
        ]);

        $barber->services()->attach(array_unique($validated['services_ids']));

        return redirect()->route('barbers.index')->with('success', 'Barber created successfully.');
    }

    /**
     * Show the form for editing the specified barber.
     */
    public function edit(Barber $barber): View
    {
        $locations = Location::all();
        $titles = BarberTitles::cases();
        $services = Service::all();

        $user = User::find($barber->user_id);
        $assignedLocationIds = $user->locations->pluck('id')->toArray();
        $assignedServiceIds = $barber->services->pluck('id')->toArray();

        return view('barbers.edit', compact('barber', 'services', 'titles', 'locations', 'assignedLocationIds', 'assignedServiceIds'));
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
            'barber_since' => 'required|string|before_or_equal:now',
            'status' => 'required|boolean',
            'title' => 'required|string',
            'password' => 'nullable|string|min:8|confirmed',
            'location_ids' => 'required|array',
            'location_ids.*' => 'exists:locations,id',
            'services_ids' => 'required|array',
            'services_ids.*' => 'exists:services,id',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'status' => $validated['status'],
        ]);

        if ($validated['password']) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        $barber->update([
           'title' => $validated['title'],
           'barber_since' => $validated['barber_since'],
        ]);

        $locationIds = $validated['location_ids'] ?? [];
        $user->locations()->sync($locationIds);

        $servicesIds = $validated['services_ids'] ?? [];
        $barber->services()->sync($servicesIds);

        return redirect()->route('barbers.index')->with('success', $user->name . ' updated successfully.');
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
