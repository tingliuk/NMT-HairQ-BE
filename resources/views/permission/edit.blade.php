<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('permission.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Edit Permission</h1>
                <p class="text-gray-600">Update permissions</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-2xl">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="p-6">
                <form method="POST" action="{{ route('permission.update', $permission) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Permission Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-charcoal mb-2">Permission Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $permission->name) }}" required autofocus 
                               placeholder="e.g., manage_reports, view_analytics"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        <p class="mt-1 text-sm text-gray-500">Use snake_case format (e.g., manage_reports)</p>
                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('permission.index') }}" class="text-gray-500 hover:text-gray-900 transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Back to Permissions
                        </a>

                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-save mr-2"></i>
                            Update Permission
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout> 