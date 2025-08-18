<x-app-layout>
    @vite('resources/js/getSpecialtiesBasedOnLocation.js')

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex gap-3">
                <a href="{{ route('barbers.index') }}" class="flex gap-2 items-center">
                    <i class="fa-solid fa-arrow-left text-gray-400 text-xl hover:text-gray-600 transition duration-200"></i>
                </a>
                <section>
                    <h1 class="text-3xl font-bold text-charcoal mb-1">Edit Barber</h1>
                    <p class="text-gray-600">Update {{ $barber->user->name }}'s information.</p>
                </section>
            </div>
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
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-6">
            <div class="col-span-2 flex justify-between">
                <div class="border rounded-lg w-full bg-white p-6">
                    <!-- Top -->
                    <form method="POST" action="{{ route('barbers.update', $barber) }}" class="flex flex-col gap-5" name="update_barber" id="update_barber">
                        @csrf
                        @method('PUT')
                        <!-- Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-charcoal mb-2">Name</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $barber->user->name) }}" required autofocus
                                   placeholder="John Doe" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('name')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Email Address -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-charcoal mb-2">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $barber->user->email) }}" required
                                   placeholder="barber@example.com" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('email')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Phone Number -->
                        <div>
                            <label for="phone" class="block text-sm font-medium text-charcoal mb-2">Phone No (e.g 0412345678)</label>
                            <input id="phone" type="tel" name="phone" pattern="^0[0-9]{9}$" value="{{ old('phone', $barber->user->phone) }}" required
                                   minlength="10" maxlength="10" placeholder="0423456789" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('phone')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Date Started -->
                        <div>
                            <label for="date_started" class="block text-sm font-medium text-charcoal mb-2">Date Started</label>
                            <input id="date_started" type="date" name="date_started" value="{{ old('date_started', $barber->date_started->format('Y-m-d')) }}" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('date_started')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-sm font-medium text-charcoal mb-2">Status</label>
                            <select id="status" name="status" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal bg-white transition-colors duration-200">
                                <option value="1" {{ old('status', $barber->user->status) == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ old('status', $barber->user->status) == 0 ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Title -->
                        <div>
                            <label for="title" class="block text-sm font-medium text-charcoal mb-2">Title</label>
                            <select id="title" name="title" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal bg-white transition-colors duration-200">
                                @foreach ($titles as $title)
                                    @if ($barber->title->id == $title->id)
                                        <option value="{{ $title->id }}" selected>{{ $title->name }}</option>
                                    @else
                                        <option value="{{ $title->id }}">{{ $title->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('status')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-charcoal mb-2">Password (leave blank to keep current)</label>
                            <input id="password" type="password" name="password"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('password')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Confirm Password -->
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-charcoal mb-2">Confirm Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            @error('password_confirmation')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Locations -->
                        <div>
                            <label class="block text-sm font-medium text-charcoal">Assign to Locations</label>
                            <p class="text-xs text-gray-500">* Select one or more locations to assign this barber.</p>
                            <div class="space-y-2 max-h-40 overflow-y-auto border border-gray-200 rounded-lg p-3">
                                @if($locations->count() > 0)
                                    @foreach($locations as $location)
                                        <label for="location_ids[]" class="flex items-center space-x-2 cursor-pointer">
                                            <input type="checkbox" name="location_ids[]" value="{{ $location->id }}"
                                                   class="rounded border-gray-300 text-lemon focus:ring-lemon"
                                                {{ in_array($location->id, old('location_ids', $assignedLocationIds)) ? 'checked' : '' }}>
                                            <span class="text-sm text-charcoal">
                                                {{ $location->name }}
                                            </span>
                                        </label>
                                    @endforeach
                                @else
                                    <p class="text-sm text-gray-500 italic">No active locations available for assignment</p>
                                @endif
                            </div>
                            @error('location_ids')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Specialties -->
                        <div>
                            <label class="block text-sm font-medium text-charcoal">Assign Specialties</label>
                            <p class="text-xs text-gray-500">* Select one or more specialties for this barber.</p>
                            <div class="space-y-2 max-h-60 overflow-y-auto border border-gray-200 rounded-lg p-3">
                                @if($locations->count() > 0)
                                    @foreach($locations as $location)
                                        @if (in_array($location->id, $assignedLocationIds))
                                            <div id="{{ $location->id }}" data-name="locations" class="mb-3">
                                                <div class="text-md text-black border-b mb-2">
                                                    {{ $location->name }}
                                                </div>

                                                <section class="flex flex-col gap-2 mb-2">
                                                    @foreach($location->services as $service)
                                                        <label for="specialties_ids[]" class="flex items-center gap-2">
                                                            <input type="checkbox" name="specialties_ids[]" value="{{ $service->id }}"
                                                                   class="rounded border-gray-300 text-lemon focus:ring-lemon"
                                                                {{ in_array($service->id, old('specialties_id', $specialties)) ? 'checked' : '' }} />
                                                            <span class="text-sm text-charcoal">{{ $service->name }}</span>
                                                        </label>
                                                    @endforeach
                                                </section>

                                            </div>
                                        @else
                                            <div id="{{ $location->id }}" data-name="locations" class="mb-3 hidden">
                                                <div class="text-md text-black border-b mb-2">
                                                    {{ $location->name }}
                                                </div>

                                                <section class="flex flex-col gap-2 mb-2">
                                                    @foreach($location->services as $service)
                                                        <label for="specialties_ids[]" class="flex items-center gap-2">
                                                            <input type="checkbox" name="specialties_ids[]" value="{{ $service->id }}"
                                                                   class="rounded border-gray-300 text-lemon focus:ring-lemon"
                                                                {{ in_array($service->id, old('specialties_id', [])) ? 'checked' : '' }} />
                                                            <span class="text-sm text-charcoal">{{ $service->name }}</span>
                                                        </label>
                                                    @endforeach
                                                </section>

                                            </div>
                                        @endif
                                    @endforeach
                                @else
                                    <p class="text-sm text-gray-500 italic">No active locations available for assignment</p>
                                @endif
                            </div>
                            @error('location_ids')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </form>

                    <!-- Bottom -->
                    <section class="flex items-center justify-between pt-5">
                        <a href="{{ route('barbers.index') }}" class="flex gap-2 items-center border border-transparent hover:border-b hover:border-b-gray-600 transition duration-150 w-max">
                            <i class="fa-solid fa-arrow-left text-gray-400 text-xl"></i>
                            <p class="text-gray-500">Back to barbers overview.</p>
                        </a>

                        <button form="update_barber" type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-plus mr-2"></i>
                            Update Barber
                        </button>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
