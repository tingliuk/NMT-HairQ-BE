<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use Illuminate\Http\Request;

class CategoryServiceController extends Controller
{
    public function index(Request $request)
    {
        // Query params
        $categoryId = $request->integer('category_id');
        $q = $request->string('q')->toString();
        $status = $request->input('status');       // 'active', 'inactive', or null
        $locationId = $request->integer('location_id');

        // Left: categories with service counts
        $categories = Category::withCount('services')
        ->orderBy('status', 'asc')       // assumes status = 1 (active), 0 (inactive)
        ->orderBy('created_at', 'desc')
        ->get();

        // Totals for ratios (X/Y)
        $totalLocations = Location::count();
        $totalBarbers = Barber::count();

        // Build services query (right pane)
        $servicesQuery = Service::query()
            ->with('category')
            ->withCount(['locations', 'barbers'])// gives locations_count & barbers_count
            ->orderBy('status', 'asc')
            ->orderBy('created_at', 'desc');

        // Apply category filter first if set
        if ($categoryId) {
            $servicesQuery->where('category_id', $categoryId);
        }

        // Apply location filter (works with or without category filter)
        if ($locationId) {
            $servicesQuery->whereHas('locations', fn ($q) => $q->where('locations.id', $locationId));
        }

        // Status filter
        if ($status === 'active') {
            $servicesQuery->where('status', 'active');
        } elseif ($status === 'inactive') {
            $servicesQuery->where('status', 'inactive');
        }

        // Search by name/description
        if (! empty($q)) {
            $servicesQuery->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        // Pagination, keep query string for filters
        $services = $servicesQuery->paginate(15)->withQueryString();

        // For filters dropdowns - if category is selected, only show locations that have services in that category
        if ($categoryId) {
            $locations = Location::select('id', 'name')
                ->whereHas('services', function ($q) use ($categoryId) {
                    $q->where('category_id', $categoryId);
                })
                ->orderBy('name')
                ->get()
                ->unique('name')
                ->values();
        } else {
            $locations = Location::select('id', 'name')
                ->orderBy('name')
                ->get()
                ->unique('name')
                ->values();
        }

        // Selected category (for header)
        $selectedCategory = $categoryId ? $categories->firstWhere('id', $categoryId) : null;

        return view('categories-services.index', compact(
            'categories',
            'services',
            'selectedCategory',
            'locations',
            'totalLocations',
            'totalBarbers',
            'categoryId',
            'locationId',
            'status',
            'q'
        ));
    }
}
