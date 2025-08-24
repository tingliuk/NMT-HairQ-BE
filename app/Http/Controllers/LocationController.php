<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Http\Requests\LocationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    /**
     * Display a listing of the locations by busiest first
     */
    public function index(): View
    {
        $locations = Location::with(['users', 'barbers', 'admins'])
            ->get()
            ->sortBy([
                // Active locations first
                fn($location) => match($location->status) {
                    'active' => 0,
                    'maintenance' => 1,                 
                    'inactive' => 2,
                },

                // Open locations second
                fn($location) => $location->isCurrentlyOpen()? 0 : 1,

                // Busiest locations third
                fn($location) =>  -$location->getCurrentWaitTime(),
            ]);
        
        return view('locations.index', compact('locations'));
    }

    /**
     * Show the form for creating a new location.
     */
    public function create(): View
    {
        return view('locations.create');
    }

    /**
     * Store a newly created location in storage.
     */
    public function store(LocationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! isset($validated['opening_hours'])) {
            $validated['opening_hours'] = Location::getDefaultOpeningHours();
        }

        Location::create($validated);

        return redirect()->route('locations.index')
            ->with('success', 'Location created successfully.');
    }

    /**
     * Display the specified location.
     */
    public function show(Location $location): View
    {
        return view('locations.show', compact('location'));
    }

    /**
     * Show the form for editing the specified location.
     */
    public function edit(Location $location): View
    {
        return view('locations.edit', compact('location'));
    }

    /**
     * Update the specified location in storage.
     */
    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $validated = $request->validated();

        if (! isset($validated['opening_hours'])) {
            $validated['opening_hours'] = Location::getDefaultOpeningHours();
        }

        $location->update($validated);

        return redirect()->route('locations.index')
            ->with('success', 'Location updated successfully.');
    }

    /**
     * Remove the specified location from storage.
     */
    public function destroy(Location $location): RedirectResponse
    {
        // Only super admins can delete locations
        if (! auth()->user()->hasRole('super admin')) {
            abort(403, 'Only super admins can delete locations.');
        }

        // Check if location has associated users
        if ($location->users()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete location. It has associated users. Please reassign or remove all users first.']);
        }

        $location->delete();

        return redirect()->route('locations.index')
            ->with('success', 'Location deleted successfully.');
    }
}
