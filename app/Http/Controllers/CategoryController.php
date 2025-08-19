<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories with their services.
     */
    public function index()
    {
        // Eager load services to avoid N+1 queries
        $categories = Category::with('services')->get();

        return view('categories-services.index', compact('categories'));
    }

    /**
         * Show the form for creating a new category.
         */
    public function create()
    {
        return view('categories-services.category.create');
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request, Category $category)
    {
        $validated = $request->validate([
             'name' => 'required|string|max:255|unique:categories,name,' . $category->id . ',id',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        Category::create($validated);

        return redirect()->route('categories-services.index')
                         ->with('success', 'Category created successfully.');
    }

    /**
     * Summary of show
     * @param \App\Models\Category $category
     * @return \Illuminate\Contracts\View\View
     */
    public function show(Category $category)
    {
        $category->load(['services']);

        return view('categories-services.category.show', compact('category'));
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(Category $category)
    {
        return view('categories-services.category.edit', compact('category'));
    }

    /**
     * Update a category.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id . ',id',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $category->update($validated);

        return redirect()->route('categories-services.index')
                         ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove a category.
     */
    public function destroy(Category $category)
    {
        // Only super admins can delete categories
        if (! auth()->user()->hasRole('super admin')) {
            abort(403, 'Only super admins can delete categories.');
        }
        // Check if location has associated services
        if ($category->services()->count() > 0) {
            return redirect()->route('categories-services.index')
                             ->with('error', 'Cannot delete category. Please delete or reassign all services in this category first.');
        }
        $category->delete();

        return redirect()->route('categories-services.index')
                         ->with('success', 'Category deleted successfully.');
    }
}
