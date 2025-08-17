<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Barbers</h1>
                <p class="text-gray-600">Manage your barbers.</p>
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

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
            <div class="col-span-3 flex justify-between">

                <!-- Heading (left side) -->
                <div class="">
                    <div>
                        <p class="text-3xl text-charcoal font-bold">All Barbers</p>
                    </div>
                </div>

                <!-- Filter, search bar (right side) -->
                <div class="flex gap-2 items-center">
                    <form action="{{ route('barbers.index') }}" name="searchForm" id="searchForm" method="GET" class="flex flex-row gap-0">
                        <section class="flex items-center gap-2 mr-2">
                            <label for="location_select" class="text-charcoal font-semibold">Locations:</label>
                            <select name="location_select" id="location_select" class="rounded-lg focus:border-transparent focus:ring-citrus border border-gray-300">
                                <option value="">All locations</option>
                                @foreach ($locations as $location)
                                    @if ((int)$selected_location === $location->id)
                                        <option value="{{ $location->id }}" selected>{{ $location->name }}</option>
                                    @else
                                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </section>

                        <x-text-input id="search"
                                      type="text"
                                      name="search"
                                      placeholder="Search by barber name"
                                      class="border border-gray-200 rounded-r-none shadow-transparent w-80 focus:border-lemon focus:ring-transparent"
                                      :value="$search??''"
                        />

                        <button type="submit"
                                form="searchForm"
                                class="text-white hover:text-gray-100
                         bg-citrus hover:bg-lemon
                           border border-gray-300
                           rounded-lg
                           transition ease-in-out duration-200
                           px-4 py-1
                           rounded-l-none">
                            <i class="fa-solid fa-magnifying-glass pr-1 aria-hidden:true"></i>
                            Search
                        </button>
                    </form>
                </div>


            </div>

            <!-- List barbers -->
            <div class="col-span-3">
                @if ($barbers->isEmpty())
                    <div>No barbers found...</div>
                @else
                    <div class="grid grid-cols-12 grid-rows-4 gap-4">
                        @foreach ($barbers as $barber)
                            <div class="col-span-2 row-span-2 border bg-white p-2 rounded-lg flex gap-2 flex-col border-white w-100 h-100">
                                <section id="actions" class="flex items-center gap-2 justify-end">
                                    <a href="{{ route("barbers.edit", $barber) }}">
                                        <i class="fa-solid fa-pen-to-square text-lemon"></i>
                                    </a>
                                    <a href="{{ route("barbers.show", $barber) }}">
                                        <i class="fa-solid fa-eye text-gray-400"></i>
                                    </a>
                                </section>

                                <section id="profile-img" class="self-center">
                                    <div class="flex bg-gray-600 justify-center items-center border border-gray-500 rounded-full w-[70px] h-[70px] text-center">
                                        <p class="text-4xl text-white">{{ ucfirst($barber->user->name)[0] }}</p>
                                    </div>
                                </section>

                                <section id="barber-info" class="gap-3 flex flex-col items-center">
                                    <section class="flex flex-col items-center">
                                        <p class="font-bold text-xl text-center">{{ $barber->user->name }}</p>
                                        <p class="font-medium text-xl text-gray-500">{{ $barber->title->name }}</p>
                                    </section>

                                    <section class="flex flex-col items-center">
                                        <div class="text-center">
                                            @foreach ($barber->user->locations as $location)
                                                @if ($loop->last)
                                                    {{ $location->name }}.
                                                @else
                                                    {{ $location->name }},
                                                @endif
                                            @endforeach
                                        </div>

                                        <p class="{{ $barber->availability_color }} text-2xl">{{ $barber->availability }}</p>
                                    </section>
                                </section>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <footer class="text-white col-span-3 place-self-center px-4 pb-2 pt-4">
                {{ $barbers->links() }}
            </footer>
        </div>
    </div>
</x-app-layout>
