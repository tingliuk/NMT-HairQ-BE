<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController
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
    public function store(Request $request)
    {
        $validate = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        Category::create($validate);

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
        $validate = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $category->update($validate);

        return redirect()->route('categories-services.index')
                         ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove a category.
     */
    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('categories-services.index')
                         ->with('success', 'Category deleted successfully.');
    }
}
