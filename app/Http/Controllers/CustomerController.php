<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private function getSharedData()
    {
        return [
            'locations' => Location::all(),
            'barbers' => Barber::all(),
            'services' => Service::all(),
        ];
    }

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
        $stats = [
            'totalCustomers' => Customer::count(),
            'totalActiveCustomers' => Customer::whereHas('user', fn ($q) => $q->where('status', true))->count(),
            'totalNewCustomers' => Customer::whereHas('user', fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))->count(),
        ];

        return view('customers.index', array_merge(
            ['customers' => $customers],
            $stats,
            $this->getSharedData()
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
    public function show(Customer $customer)
    {
        return view('customers.show', array_merge(
            ['customer' => $customer],
            $this->getSharedData()
        ));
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

    public function delete(Customer $customer)
    {
        // Only super admins can access this
        if (! auth()->user()->hasRole(['admin', 'super admin'])) {
            abort(403, 'Only admins can delete customers.');
        }

        return view('customers.delete', compact('customer'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Customer $customer)
    {
        // Validate reassignment data
        $validated = $request->validate([
            'confirm_deletion' => 'required|accepted',
        ]);

        try {
            User::where('id', $customer->user_id)->delete();

            return redirect()->route('customers.index')
                ->with('success', 'Customer deleted successfully.');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete customer. Please try again.']);
        }
    }
}
