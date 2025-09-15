<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('customers.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Delete Customer</h1>
                <p class="text-gray-600">Delete Customer: {{ $customer->user->name }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Check Customer Details</h3>
            </div>
            <div class="p-6">

                <!-- Error Messages -->
                @if($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fa-solid fa-exclamation-circle text-red-600 mr-3"></i>
                            <div>
                                <p class="text-sm text-red-700 mt-1">
                                    {{ $errors->first() }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Warning Messages -->
                @if(session('warning'))
                    <div class="mb-6 p-4 bg-orange-50 border border-orange-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fa-solid fa-exclamation-triangle text-orange-600 mr-3"></i>
                            <div>
                                <h4 class="text-sm font-medium text-orange-800">Warning</h4>
                                <p class="text-sm text-orange-700 mt-1">{{ session('warning') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('DELETE')

                    <!-- Content -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
                        <div class="col-span-1 flex justify-between">
                            <div class="border rounded-lg w-full bg-white p-6">
                                <!-- Top -->
                                <section class="flex justify-between gap-2">
                                    <!-- Info -->
                                    <section class="flex flex-col gap-5">
                                        <div>
                                            <div class="font-bold">Name:</div>
                                            <p>{{ $customer->user->name }}</p>
                                        </div>

                                        <div>
                                            <div class="font-bold">Phone No:</div>
                                            <p>{{ $customer->user->phone }}</p>
                                        </div>

                                        <div>
                                            <div class="font-bold">Email:</div>
                                            <p>{{ $customer->user->email }}</p>
                                        </div>

                                        <div>
                                            <div class="font-bold">Customer Since:</div>
                                            <p>{{ $customer->user->created_at->format('F j, Y') }}</p>
                                        </div>
                                    </section>
                                </section>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('customers.index') }}"
                           class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors duration-200">
                            Cancel
                        </a>

                        <div class="flex items-center space-x-3">
                            <div class="text-sm text-gray-600">
                                <input type="checkbox" name="confirm_deletion" required class="mr-2">
                                <label for="confirmDeletion">I understand this action cannot be undone</label>
                            </div>
                            <button type="submit"
                                    class="px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors duration-200">
                                Delete Customer
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
