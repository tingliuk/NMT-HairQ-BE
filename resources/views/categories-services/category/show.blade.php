<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('categories-services.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Category Information</h1>
                <p class="text-gray-600">View category details</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-charcoal">Category Details</h3>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $category->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ ucfirst($category->status) }}
                    </span>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Category Name -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Category Name</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900 font-medium">{{ $category->name }}</p>
                        </div>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Status</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 rounded-full {{ $category->status === 'active' ? 'bg-green-500' : 'bg-red-500' }}"></div>
                                <p class="text-gray-900">{{ ucfirst($category->status) }}</p>
                            </div>
                        </div>
                    </div>


                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-charcoal mb-2">Description</label>
                        <div class="p-3 bg-gray-50 rounded-md border min-h-[80px]">
                            <p class="text-gray-900">{{ $category->description ?: 'No description provided' }}</p>
                        </div>
                    </div>
    

                    
                </div>

                <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200 space-x-3">
                    <a href="{{ route('categories-services.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        Back to Categories
                    </a>
                    <a href="{{ route('categories.edit', $category) }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                        <i class="fa-solid fa-edit mr-2"></i>
                        Edit Category
                    </a>
                    <form action="{{ route('categories.destroy', $category) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this category? This action cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                            <i class="fa-solid fa-trash mr-2"></i>
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>