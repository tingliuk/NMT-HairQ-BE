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
        $locationId = $request->integer('location_id'); // when set, ignore category

        // Left: categories with service counts
        $categories = Category::withCount('services')->get();

        // Totals for ratios (X/Y)
        $totalLocations = Location::count();
        $totalBarbers = Barber::count();

        // Build services query (right pane)
        $servicesQuery = Service::query()
            ->with('category')
            ->withCount(['locations', 'barbers']); // gives locations_count & barbers_count

        // If location filter is set, list services offered at that location (ignore category)
        if ($locationId) {
            $servicesQuery->whereHas('locations', fn ($q) => $q->where('locations.id', $locationId));
        } elseif ($categoryId) {
            $servicesQuery->where('category_id', $categoryId);
        }

        // Status filter
        if ($status === 'active') {
            $servicesQuery->where('status', 1);
        } elseif ($status === 'inactive') {
            $servicesQuery->where('status', 0);
        }

        // Search by name/description
        if (! empty($q)) {
            $servicesQuery->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        // Pagination, keep query string for filters
        $services = Service::query()
            ->with(['category']) // if you show category name somewhere
            ->withCount(['locations', 'barbers'])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('location_id'), fn ($q) => $q->whereHas('locations', fn ($qq) => $qq->where('locations.id', $request->location_id)))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('description', 'like', '%'.$request->q.'%');
            }))
            ->paginate(25);

        // For filters dropdowns
        $locations = Location::orderBy('name')->get();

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
