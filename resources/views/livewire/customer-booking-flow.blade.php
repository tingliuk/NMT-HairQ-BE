<div class="flex items-center justify-center px-4 min-h-[60vh]">
    <div class="bg-white/80 backdrop-blur-sm shadow-2xl rounded-3xl p-10 md:p-16 w-full max-w-7xl">

        <!-- Progress Tracker -->
        <div class="bg-white/80 backdrop-blur-sm shadow-2xl rounded-3xl p-10 md:p-16">
            <div class="flex items-center justify-center mb-12 space-x-4 w-full">
                @foreach ([1=>'Start',2=>'Location',3=>'Service',4=>'Barber',5=>'Review'] as $i=>$label)
                    <div class="flex items-center space-x-2">
                        <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition
                            {{ $step === $i ? 'bg-lemon text-black shadow-xl scale-110' : ($step > $i ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500') }}">
                            @if($step > $i)
                                <i class="fa-solid fa-check"></i>
                            @else
                                {{ $i }}
                            @endif
                        </div>
                        <span class="text-sm font-semibold {{ $step === $i ? 'text-lemon' : 'text-gray-600' }}">
                            {{ $label }}
                        </span>
                    </div>
                    @if($i < 5)
                        <div class="flex-1 h-1 rounded-full {{ $step > $i ? 'bg-gradient-to-r from-lemon to-green-400' : 'bg-gray-300' }}"></div>
                    @endif
                @endforeach
            </div>

            {{-- Step 1: Start --}}
            @if($step === 1)
                <div class="flex flex-col md:flex-row items-center justify-center min-h-[60vh] px-4 md:px-16 gap-10">

                    <!-- Left: Text Content -->
                    <div class="flex-1 text-center md:text-left space-y-6 animate-fade-in-up">
                        <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 tracking-tight">
                            Ready for a Fresh Cut?
                        </h2>
                        <p class="text-gray-600 text-lg md:text-xl max-w-md">
                            Quickly join the queue, choose your service and barber, and get a style you love.
                        </p>
                        <button wire:click="start"
                                class="inline-flex items-center justify-center px-14 py-5 bg-lemon text-black text-xl font-bold rounded-3xl shadow-xl hover:shadow-2xl hover:scale-105 transition-all duration-300 ease-in-out">
                            Start
                            <i class="fa-solid fa-arrow-right ml-3 text-lg"></i>
                        </button>
                    </div>

                    <!-- Right: Illustration / Accent -->
                    <div class="w-44 h-44 md:w-52 md:h-52 rounded-full bg-gradient-to-br from-lemon/60 to-apricot/50 flex items-center justify-center shadow-2xl transform hover:scale-105 transition-transform duration-300 relative overflow-hidden">

                        <!-- Main Icon -->
                        <i class="fa-solid fa-scissors text-white text-5xl md:text-6xl"></i>

                        <!-- Decorative small scissors inside the circle -->
                        <i class="fa-solid fa-scissors text-white text-2xl absolute top-3 left-3 animate-bounce-slow"></i>
                        <i class="fa-solid fa-scissors text-white text-2xl absolute bottom-3 right-3 animate-bounce-slow delay-200"></i>

                        <!-- Optional subtle glow / particles -->
                        <span class="absolute w-2 h-2 bg-white rounded-full top-5 left-16 opacity-30 animate-pulse-slow"></span>
                        <span class="absolute w-2 h-2 bg-white rounded-full bottom-6 right-14 opacity-30 animate-pulse-slow delay-150"></span>
                    </div>


                </div>
            @endif


            {{-- Step 2: Location --}}
            @if($step === 2)
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Location
                    </h2>
                </div>
                <div class="w-full max-w-4xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @forelse($locations as $location)
                        <button type="button"
                                wire:click="selectLocation({{ $location->id }})"
                                class="relative w-full text-left bg-white rounded-2xl shadow-md hover:shadow-2xl transition transform hover:-translate-y-1 border
                        {{ ($locationId ?? null) == $location->id ? 'border-lemon ring-2 ring-lemon' : 'border-gray-200' }}">
                            <div class="px-6 py-5 border-b">
                                <div class="flex justify-between items-start">
                                    <h3 class="text-lg font-bold text-gray-800">{{ $location->name }}</h3>
                                    <div class="flex items-center space-x-2">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $location->getStatusClass() }}">
                                    {{ $location->getStatusDescription() }}
                                </span>
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $location->getOpenClass() }}">
                                    {{ $location->isCurrentlyOpen() ? 'Open' : 'Closed' }}
                                </span>
                                    </div>
                                </div>
                                <p class="text-sm text-gray-500 mt-2">{{ $location->address ?? 'Address not set' }}</p>
                            </div>
                            <div class="px-6 py-5 space-y-3">
                                <div class="flex items-center justify-between text-sm text-gray-600">
                                    <div class="flex items-center space-x-2">
                                        <i class="fa-solid fa-scissors text-lemon"></i>
                                        <span>{{ $location->barbers_count }} Barbers</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <i class="fa-solid fa-clock text-lemon"></i>
                                        <span>{{ $location->getDayHours(now()->format('l')) }}</span>
                                    </div>
                                </div>
                                <div class="text-sm text-gray-600 space-y-1">
                                    @if($location->phone)
                                        <div class="flex items-center space-x-2">
                                            <i class="fa-solid fa-phone text-lemon"></i>
                                            <span>{{ $location->phone }}</span>
                                        </div>
                                    @endif
                                    @if($location->email)
                                        <div class="flex items-center space-x-2">
                                            <i class="fa-solid fa-envelope text-lemon"></i>
                                            <span>{{ $location->email }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="px-6 py-3 border-t bg-yellow-50 text-right">
                                <span class="text-sm text-lemon font-semibold">Select location →</span>
                            </div>
                            @if(($locationId ?? null) == $location->id)
                                <span class="absolute top-3 right-3 bg-lemon text-white text-xs px-2 py-1 rounded-full shadow">✓ Selected</span>
                            @endif
                        </button>
                    @empty
                        <p class="text-gray-600 col-span-full">No locations available at the moment.</p>
                    @endforelse
                </div>
                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button wire:click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            @endif

            {{-- Step 3: Service --}}
            @if($step === 3)
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Service
                    </h2>
                </div>

                @foreach($categories as $category)
                    @if($category->services->count() > 0)
                        <div class="mb-8 text-center"> <!-- Center everything inside -->
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">{{ $category->name }}</h3>
                            <div class="w-full max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 justify-center">
                                @foreach($category->services as $service)
                                    <button type="button"
                                            wire:click="selectService({{ $service->id }})"
                                            class="relative group w-full text-left bg-white rounded-2xl p-5 shadow-md hover:shadow-2xl transition transform hover:-translate-y-1 border
                    {{ ($serviceId ?? null) == $service->id ? 'border-lemon ring-2 ring-lemon' : 'border-gray-200' }}">
                                        <div class="flex justify-between items-center mb-3">
                                            <h4 class="text-lg font-semibold text-gray-800">{{ $service->name }}</h4>
                                            <span class="px-2 py-1 text-xs rounded-full bg-lemon/10 text-lemon font-medium">
                                {{ $service->duration_minutes ?? '--' }} min
                            </span>
                                        </div>
                                        @if(!empty($service->description))
                                            <p class="text-sm text-gray-500 line-clamp-2">{{ $service->description }}</p>
                                        @endif
                                        <div class="mt-4 flex justify-between items-center">
                                            <div></div>
                                            <div class="text-right">
                                                <div class="text-gray-700 font-bold">${{ number_format($service->price ?? 0, 2) }}</div>
                                                <div class="text-xs text-lemon opacity-0 group-hover:opacity-100 transition">Select →</div>
                                            </div>
                                        </div>
                                        @if(($serviceId ?? null) == $service->id)
                                            <span class="absolute top-3 right-3 bg-lemon text-white text-xs px-2 py-1 rounded-full shadow">✓ Selected</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach

                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button wire:click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            @endif


                {{-- Step 4: Barber --}}
            @if($step === 4)
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Barber
                    </h2>
                    <p class="text-sm text-gray-600 mt-2">Service: <span class="font-semibold">{{ $serviceName }}</span></p>
                </div>
                <div class="w-full max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse($barbers as $barber)
                        <button type="button"
                                wire:click="selectBarber({{ $barber->id }})"
                                class="relative w-full bg-white rounded-2xl shadow-md hover:shadow-2xl transition transform hover:-translate-y-1 flex flex-col items-center p-5">
                            <div class="flex justify-center items-center bg-gray-600 rounded-full w-20 h-20 text-white text-4xl mb-3">
                                {{ ucfirst($barber->name)[0] }}
                            </div>
                            <div class="text-center space-y-1">
                                <p class="font-bold text-lg text-gray-800">{{ $barber->name }}</p>
                                @if($barber->title)
                                    <p class="text-gray-500 text-sm">{{ $barber->title }}</p>
                                @endif
                                <p class="text-gray-600 text-xs mt-1">
                                    @foreach ($barber->locations as $location)
                                        {{ $loop->last ? $location->name : $location->name . ',' }}
                                    @endforeach
                                </p>
                                @if(isset($barber->availability))
                                    <p class="{{ $barber->availability_color }} font-semibold mt-2">
                                        {{ $barber->availability }}
                                    </p>
                                @endif
                            </div>
                            <div class="mt-3 text-xs text-gray-500">Select barber →</div>
                            @if(($barberId ?? null) == $barber->id)
                                <span class="absolute top-3 right-3 bg-lemon text-white text-xs px-2 py-1 rounded-full shadow">✓ Selected</span>
                            @endif
                        </button>
                    @empty
                        <p class="text-gray-600 col-span-full">No barbers available.</p>
                    @endforelse
                </div>
                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button wire:click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            @endif

            {{-- Step 5: Review --}}
            @if($step === 5)
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Review & Join
                    </h2>
                </div>
                <div class="w-full max-w-4xl mx-auto bg-white rounded-2xl shadow-md border border-gray-200 p-6 text-left space-y-3">
                    <div class="flex justify-between w-full">
                        <span class="text-gray-600">Location</span>
                        <span class="font-semibold text-gray-800">{{ $locationName }}</span>
                    </div>
                    <div class="flex justify-between w-full">
                        <span class="text-gray-600">Service</span>
                        <span class="font-semibold text-gray-800">{{ $serviceName }}</span>
                    </div>
                    <div class="flex justify-between w-full">
                        <span class="text-gray-600">Barber</span>
                        <span class="font-semibold text-gray-800">{{ $barberName }}</span>
                    </div>
                    <div class="flex justify-between w-full border-t pt-3">
                        <span class="text-gray-700 font-semibold">Total</span>
                        <span class="text-gray-800 font-bold">${{ number_format($servicePrice ?? 0, 2) }}</span>
                    </div>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4 w-full max-w-4xl mx-auto">
                    <button wire:click="back"
                            class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium transition">
                        Back
                    </button>
                    <button wire:click="joinQueue"
                            class="w-full sm:w-auto px-8 py-4 rounded-2xl bg-lemon text-black font-bold hover:bg-yellow-500 shadow-xl transition">
                        Join the Queue
                    </button>
                </div>
                @if (session()->has('success'))
                    <p class="mt-4 text-green-600 font-bold">{{ session('success') }}</p>
                @endif
            @endif

            {{-- Guest Modal --}}
            @if($showGuestModal)
                <div class="fixed inset-0 flex items-center justify-center z-50">
                    <!-- Backdrop with smooth fade -->
                    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300 ease-in-out"
                         wire:click="$set('showGuestModal', false)"></div>

                    <!-- Modal content -->
                    <div class="relative bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md z-10 transform transition-all duration-300 ease-in-out scale-95 opacity-0 animate-fade-in-up">
                        <h3 class="text-2xl font-bold mb-6 text-gray-900 text-center">Almost There 🚀</h3>
                        <p class="text-gray-600 text-center mb-6">We just need your details to confirm your spot in the queue.</p>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Your Name</label>
                                <input type="text" wire:model.defer="guestName"
                                       class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-lemon focus:ring-lemon p-3"/>
                                @error('guestName') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Phone Number</label>
                                <input type="text" wire:model.defer="guestPhone"
                                       class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-lemon focus:ring-lemon p-3"/>
                                @error('guestPhone') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mt-8 flex justify-end space-x-3">
                            <button wire:click="$set('showGuestModal', false)"
                                    class="px-5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                                Cancel
                            </button>
                            <button wire:click="confirmGuestJoin"
                                    class="px-6 py-3 rounded-xl bg-lemon text-black font-bold hover:bg-yellow-500 shadow-md transition">
                                Confirm & Join
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
