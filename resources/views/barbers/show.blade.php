<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex gap-3">
                <a href="{{ route('barbers.index') }}" class="flex gap-2 items-center">
                    <i class="fa-solid fa-arrow-left text-gray-400 text-xl hover:text-gray-600 transition duration-200"></i>
                </a>
                <section>
                    <h1 class="text-3xl font-bold text-charcoal mb-1">Barber Information</h1>
                    <p class="text-gray-600">Information about {{ $barber->user->name }}.</p>
                </section>
            </div>
            <a href="{{ route('barbers.create') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                <i class="fa-solid fa-plus mr-2"></i>
                Add New Barber
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                    <i class="fa-solid fa-circle-check w-5 h-5 mr-2 text-green-500"></i>
                    {{ session('success') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-green-700 hover:text-green-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                    <i class="fa-solid fa-circle-info w-5 h-5 mr-2 text-blue-500"></i>
                    {{ session('error') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-red-700 hover:text-red-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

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
                                <p>{{ $barber->user->name }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Phone No:</div>
                                <p>{{ $barber->user->phone }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Email:</div>
                                <p>{{ $barber->user->email }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Date started:</div>
                                <p>{{ $barber->date_started->format('F j, Y') }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Title:</div>
                                <p>{{ $barber->title->name }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Years of exp:</div>
                                <p>{{ $barber->experience_years }}</p>
                            </div>

                            <div>
                                <div class="font-bold">Specialties:</div>
                                <p>
                                    @foreach ($barber->services as $service)
                                        @if ($loop->last)
                                            {{ $service->name }}.
                                        @else
                                            {{ $service->name }},
                                        @endif
                                    @endforeach
                                </p>
                            </div>

                            <div>
                                <div class="font-bold">Location(s):</div>
                                <p>
                                    @foreach ($barber->user->locations as $location)
                                        @if ($loop->last)
                                            {{ $location->name }}.
                                        @else
                                            {{ $location->name }},
                                        @endif
                                    @endforeach
                                </p>
                            </div>

                            <div>
                                <div class="font-bold">Status</div>
                                <p class="{{ $barber->user->status == 1 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $barber->user->status == 1 ? 'Active' : 'Inactive' }}
                                </p>
                            </div>
                        </section>

                        <!-- Profile picture -->
                        <section class="">
                            <div class="flex bg-gray-600 justify-center items-center border border-gray-500 rounded-full w-[80px] h-[80px] text-center">
                                <p class="text-5xl text-white">{{ ucfirst($barber->user->name)[0] }}</p>
                            </div>
                        </section>
                    </section>

                    <!-- Bottom -->
                    <section class="flex items-center justify-between pt-5">
                        <a href="{{ route('barbers.index') }}" class="flex gap-2 items-center border border-transparent hover:border-b hover:border-b-gray-600 transition duration-150 w-max">
                            <i class="fa-solid fa-arrow-left text-gray-400 text-xl"></i>
                            <p class="text-gray-500">Back to barbers overview.</p>
                        </a>

                        <div class="w-max flex items-center gap-5">
                            <a href="{{ route("barbers.edit", $barber) }}">
                                <i class="fa-solid fa-pen-to-square text-citrus text-xl hover:text-lemon duration-200 transition"></i>
                            </a>

                            <form method="POST" action="{{ route('barbers.destroy', $barber) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-800 transition-colors duration-200" onclick="return confirm('Are you sure you want to delete this barber?')">
                                    <i class="fa-solid fa-trash text-xl"></i>
                                </button>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
