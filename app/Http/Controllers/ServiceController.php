<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController
{
    /**
     * Display a listing of services.
     */
    public function index()
    {
        // Eager load services to avoid N+1 queries
        $services = Service::with('category')->get();

        return view('categories-services.index', compact('services'));
    }

    /**
     * Summary of create
     * @return \Illuminate\Contracts\View\View
     */
    public function create()
    {
        $categories = Category::all();
        $locations = Location::all();

        return view('categories-services.service.create', compact('categories', 'locations'));
    }

    /**
     * Summary of store
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'locations' => 'array',
            'locations.*' => 'exists:locations,id',
            'barbers' => 'array',
            'barbers.*' => 'exists:barbers,id',
        ]);

        $services = Service::create($validated);
        if (isset($validated['locations'])) {
            $services->locations()->sync($validated['locations']);
        }
        if (isset($validated['barbers'])) {
            $services->barbers()->sync($validated['barbers']);
        }

        return redirect()->route('categories-services.index')->with('success', 'Service created successfully.');
    }

    // public function show(Service $services)
    // {
    //     if (! $services->exists) {
    //         abort(404, 'Service not found');
    //     }
    //     $services->load(['category']);

    //     return view('categories-services.service.show', compact('services'));
    // }
    // In your ServiceController.php
    public function show($id)  // Change from Service $service to $id
    {
        $service = Service::with('category')->findOrFail($id);
        
        return view('categories-services.service.show', compact('service'));
    }

    /**
     * Summary of edit
     * @param \App\Models\Service $service
     * @return \Illuminate\Contracts\View\View
     */
    public function edit(Service $service)
    {
        $categories = Category::all();
        $locations = Location::all();

        return view('categories-services.service.edit', compact('service', 'categories', 'locations'));
    }

    /**
     * Summary of update
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Service $services
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'locations' => 'array',
            'locations.*' => 'exists:locations,id',
            'barbers' => 'array',
            'barbers.*' => 'exists:barbers,id',
        ]);

        $service->update($validated);
        if (isset($validated['locations'])) {
            $service->locations()->sync($validated['locations']);
        }
        if (isset($validated['barbers'])) {
            $service->barbers()->sync($validated['barbers']);
        }

        return redirect()->route('categories-services.index')->with('success', 'Service updated successfully.');
    }
    
    /**
     * Summary of destroy
     * @param \App\Models\Service $services
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return redirect()->route('categories-services.index')->with('success', 'Service deleted successfully.');
    }
}
