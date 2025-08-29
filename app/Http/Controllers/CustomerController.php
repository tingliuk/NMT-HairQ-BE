<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Service;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Validate input
        $validated = request()->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|boolean',
            'member_years' => 'nullable|integer|min:0|max:11',
            'location' => 'nullable|exists:locations,id',
        ]);

        // Use validated data
        $search = $validated['search'] ?? null;
        $status = $validated['status'] ?? null;
        $memberYears = $validated['member_years'] ?? null;
        $location = $validated['location'] ?? null;

        $customers = Customer::with('user')
            ->search($search)
            ->status($status)
            ->memberYears($memberYears)
            ->preferredLocation($location)
            ->orderBy('created_at', 'desc')
            ->paginate(25)
            ->withQueryString();

        // Stats
        $totalCustomers = Customer::count();
        $totalActiveCustomers = Customer::whereHas('user', fn ($q) => $q->where('status', true))->count();
        $totalNewCustomers = Customer::whereHas('user', fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))->count();

        // Other data
        $locations = Location::all();
        $barbers = Barber::all();
        $services = Service::all();

        return view('customers.index', compact(
            'customers',
            'locations',
            'barbers',
            'services',
            'totalCustomers',
            'totalActiveCustomers',
            'totalNewCustomers'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
