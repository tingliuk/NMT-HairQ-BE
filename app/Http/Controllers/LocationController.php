<?php

namespace App\Http\Controllers;

use App\Models\Location;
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
        $locations = Location::all()->sortBy([
            // First sort: operational and open locations by busiest first
            function ($location) {
                if ($location->status === 'active' && $location->isCurrentlyOpen()) {
                    return -$location->getCurrentWaitTime();
                }

                return 999;
            },
            // Second sort: by name for locations with same priority
            'name',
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
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|in:active,inactive,maintenance',
            'opening_hours' => 'nullable|array',
            'opening_hours.*.open' => 'nullable|date_format:H:i',
            'opening_hours.*.close' => 'nullable|date_format:H:i|after:opening_hours.*.open',
            'opening_hours.*.closed' => 'boolean',
        ]);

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
    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|in:active,inactive,maintenance',
            'opening_hours' => 'nullable|array',
            'opening_hours.*.open' => 'nullable|date_format:H:i',
            'opening_hours.*.close' => 'nullable|date_format:H:i|after:opening_hours.*.open',
            'opening_hours.*.closed' => 'boolean',
        ]);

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
