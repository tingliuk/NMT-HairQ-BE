<div class="flex items-center justify-center px-4 min-h-[60vh]" x-data="bookingFlow">
    <div class="bg-white/80 backdrop-blur-sm shadow-2xl rounded-3xl p-10 md:p-16 w-full max-w-7xl">

        <!-- Progress Tracker -->
        <div class="bg-white/80 backdrop-blur-sm shadow-2xl rounded-3xl p-10 md:p-16">
            <div class="flex items-center justify-center mb-12 space-x-4 w-full">
                <!-- Step 1 -->
                <div class="flex items-center space-x-2">
                    <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition"
                         :class="getStepStatus(1) === 'active' ? 'bg-lemon text-black shadow-xl scale-110' : (getStepStatus(1) === 'completed' ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500')">
                        <template x-if="getStepStatus(1) === 'completed'"><i class="fa-solid fa-check"></i></template>
                        <template x-if="getStepStatus(1) !== 'completed'"><span>1</span></template>
                    </div>
                    <span class="text-sm font-semibold" :class="step === 1 ? 'text-lemon' : 'text-gray-600'">Start</span>
                </div>
                <div class="flex-1 h-1 rounded-full" :class="step > 1 ? 'bg-gradient-to-r from-lemon to-green-400' : 'bg-gray-300'"></div>
                
                <!-- Step 2 -->
                <div class="flex items-center space-x-2">
                    <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition"
                         :class="getStepStatus(2) === 'active' ? 'bg-lemon text-black shadow-xl scale-110' : (getStepStatus(2) === 'completed' ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500')">
                        <template x-if="getStepStatus(2) === 'completed'"><i class="fa-solid fa-check"></i></template>
                        <template x-if="getStepStatus(2) !== 'completed'"><span>2</span></template>
                    </div>
                    <span class="text-sm font-semibold" :class="step === 2 ? 'text-lemon' : 'text-gray-600'">Location</span>
                </div>
                <div class="flex-1 h-1 rounded-full" :class="step > 2 ? 'bg-gradient-to-r from-lemon to-green-400' : 'bg-gray-300'"></div>
                
                <!-- Step 3 -->
                <div class="flex items-center space-x-2">
                    <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition"
                         :class="getStepStatus(3) === 'active' ? 'bg-lemon text-black shadow-xl scale-110' : (getStepStatus(3) === 'completed' ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500')">
                        <template x-if="getStepStatus(3) === 'completed'"><i class="fa-solid fa-check"></i></template>
                        <template x-if="getStepStatus(3) !== 'completed'"><span>3</span></template>
                    </div>
                    <span class="text-sm font-semibold" :class="step === 3 ? 'text-lemon' : 'text-gray-600'">Service</span>
                </div>
                <div class="flex-1 h-1 rounded-full" :class="step > 3 ? 'bg-gradient-to-r from-lemon to-green-400' : 'bg-gray-300'"></div>
                
                <!-- Step 4 -->
                <div class="flex items-center space-x-2">
                    <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition"
                         :class="getStepStatus(4) === 'active' ? 'bg-lemon text-black shadow-xl scale-110' : (getStepStatus(4) === 'completed' ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500')">
                        <template x-if="getStepStatus(4) === 'completed'"><i class="fa-solid fa-check"></i></template>
                        <template x-if="getStepStatus(4) !== 'completed'"><span>4</span></template>
                    </div>
                    <span class="text-sm font-semibold" :class="step === 4 ? 'text-lemon' : 'text-gray-600'">Barber</span>
                </div>
                <div class="flex-1 h-1 rounded-full" :class="step > 4 ? 'bg-gradient-to-r from-lemon to-green-400' : 'bg-gray-300'"></div>
                
                <!-- Step 5 -->
                <div class="flex items-center space-x-2">
                    <div class="w-12 h-12 flex items-center justify-center rounded-full font-bold transition"
                         :class="getStepStatus(5) === 'active' ? 'bg-lemon text-black shadow-xl scale-110' : (getStepStatus(5) === 'completed' ? 'bg-green-500 text-white shadow' : 'bg-gray-200 text-gray-500')">
                        <span>5</span>
                    </div>
                    <span class="text-sm font-semibold" :class="step === 5 ? 'text-lemon' : 'text-gray-600'">Review</span>
                </div>
            </div>

            {{-- Step 1: Start --}}
            <div x-show="step === 1" x-transition>
                <div class="flex flex-col md:flex-row items-center justify-center min-h-[60vh] px-4 md:px-16 gap-10">
                    <!-- Left: Text Content -->
                    <div class="flex-1 text-center md:text-left space-y-6 animate-fade-in-up">
                        <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 tracking-tight">
                            Ready for a Fresh Cut?
                        </h2>
                        <p class="text-gray-600 text-lg md:text-xl max-w-md">
                            Quickly join the queue, choose your service and barber, and get a style you love.
                        </p>
                        <button @click="start"
                                class="inline-flex items-center justify-center px-14 py-5 bg-lemon text-black text-xl font-bold rounded-3xl shadow-xl hover:shadow-2xl hover:scale-105 transition-all duration-300 ease-in-out">
                            Start
                            <i class="fa-solid fa-arrow-right ml-3 text-lg"></i>
                        </button>
                    </div>

                    <!-- Right: Illustration / Accent -->
                    <div class="w-44 h-44 md:w-52 md:h-52 rounded-full bg-gradient-to-br from-lemon/60 to-apricot/50 flex items-center justify-center shadow-2xl transform hover:scale-105 transition-transform duration-300 relative overflow-hidden">
                        <i class="fa-solid fa-scissors text-white text-5xl md:text-6xl"></i>
                        <i class="fa-solid fa-scissors text-white text-2xl absolute top-3 left-3 animate-bounce-slow"></i>
                        <i class="fa-solid fa-scissors text-white text-2xl absolute bottom-3 right-3 animate-bounce-slow delay-200"></i>
                        <span class="absolute w-2 h-2 bg-white rounded-full top-5 left-16 opacity-30 animate-pulse-slow"></span>
                        <span class="absolute w-2 h-2 bg-white rounded-full bottom-6 right-14 opacity-30 animate-pulse-slow delay-150"></span>
                    </div>
                </div>
            </div>

            {{-- Step 2: Location --}}
            <div x-show="step === 2" x-transition>
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Location
                    </h2>
                </div>
                <div class="w-full max-w-4xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <template x-for="location in locations" :key="location.id">
                        <div @click="selectLocation(location)" 
                             class="bg-white rounded-2xl shadow-lg border-2 border-transparent hover:border-lemon p-6 cursor-pointer transform hover:scale-105 transition-all duration-300">
                            <h3 class="text-xl font-bold text-gray-900 mb-3" x-text="location.name"></h3>
                            <p class="text-gray-600 text-sm mb-2">
                                <i class="fa-solid fa-location-dot mr-2 text-lemon"></i>
                                <span x-text="location.address"></span>
                            </p>
                            <p class="text-gray-600 text-sm mb-2">
                                <i class="fa-solid fa-phone mr-2 text-lemon"></i>
                                <span x-text="location.phone"></span>
                            </p>
                            <p class="text-gray-600 text-sm">
                                <i class="fa-solid fa-users mr-2 text-lemon"></i>
                                <span x-text="location.barbers_count + ' Barbers'"></span>
                            </p>
                        </div>
                    </template>
                </div>
                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button @click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            </div>

            {{-- Step 3: Service --}}
            <div x-show="step === 3" x-transition>
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Service
                    </h2>
                </div>
                <div class="w-full max-w-4xl mx-auto space-y-8">
                    <template x-for="category in categories" :key="category.id">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-800 mb-4" x-text="category.name"></h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <template x-for="service in category.services" :key="service.id">
                                    <div @click="selectService(service)" 
                                         class="bg-white rounded-2xl shadow-lg border-2 border-transparent hover:border-lemon p-6 cursor-pointer transform hover:scale-105 transition-all duration-300">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="text-lg font-bold text-gray-900" x-text="service.name"></h4>
                                            <span class="text-lemon font-bold text-lg" x-text="'$' + service.price"></span>
                                        </div>
                                        <p class="text-gray-600 text-sm mb-2" x-text="service.description"></p>
                                        <p class="text-gray-500 text-xs">
                                            <i class="fa-solid fa-clock mr-1"></i>
                                            <span x-text="service.duration_minutes + ' min'"></span>
                                        </p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button @click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            </div>

            {{-- Step 4: Barber --}}
            <div x-show="step === 4" x-transition>
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Choose Your Barber
                    </h2>
                    <p class="text-sm text-gray-600 mt-2">
                        Service: <span class="font-semibold" x-text="serviceName"></span>
                    </p>
                </div>
                <div class="w-full max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <template x-for="barber in barbers" :key="barber.id">
                        <div @click="selectBarber(barber)" 
                             class="bg-white rounded-2xl shadow-lg border-2 border-transparent hover:border-lemon p-6 cursor-pointer transform hover:scale-105 transition-all duration-300 flex flex-col items-center">
                            <div class="w-20 h-20 rounded-full bg-lemon flex items-center justify-center text-3xl font-bold text-white mb-4">
                                <span x-text="barber.name.charAt(0).toUpperCase()"></span>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900 mb-1" x-text="barber.name"></h4>
                            <template x-if="barber.locations && barber.locations[0]">
                                <p class="text-gray-600 text-sm" x-text="barber.locations[0].name"></p>
                            </template>
                        </div>
                    </template>
                    <template x-if="barbers.length === 0 && !loading">
                        <div class="col-span-full text-center text-gray-500 py-8">
                            No barbers available for this location
                        </div>
                    </template>
                </div>
                <div class="mt-8 w-full max-w-4xl mx-auto">
                    <button @click="back" class="text-gray-600 underline hover:text-gray-900">Back</button>
                </div>
            </div>

            {{-- Step 5: Review --}}
            <div x-show="step === 5" x-transition>
                <div class="text-center mb-6">
                    <h2 class="text-3xl font-bold text-gray-900 border-b-4 border-lemon inline-block pb-1">
                        Review & Join
                    </h2>
                </div>
                <div class="w-full max-w-4xl mx-auto bg-white rounded-2xl shadow-md border border-gray-200 p-6 text-left space-y-3">
                    <div class="flex justify-between items-center py-2 border-b border-gray-200">
                        <span class="text-gray-600 font-medium">Location:</span>
                        <span class="text-gray-900 font-bold" x-text="locationName"></span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-200">
                        <span class="text-gray-600 font-medium">Service:</span>
                        <span class="text-gray-900 font-bold" x-text="serviceName"></span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-200">
                        <span class="text-gray-600 font-medium">Barber:</span>
                        <span class="text-gray-900 font-bold" x-text="barberName || 'Any Available'"></span>
                    </div>
                    <div class="flex justify-between items-center py-2 bg-lemon/10 rounded-lg px-3">
                        <span class="text-gray-900 font-bold text-lg">Total Price:</span>
                        <span class="text-lemon font-bold text-2xl" x-text="'$' + servicePrice"></span>
                    </div>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4 w-full max-w-4xl mx-auto">
                    <button @click="back" 
                            class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium transition">
                        Back
                    </button>
                    <button @click="joinQueue" 
                            :disabled="loading"
                            class="w-full sm:w-auto px-8 py-4 rounded-2xl bg-lemon text-black font-bold hover:bg-yellow-500 shadow-xl transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!loading">Join the Queue</span>
                        <span x-show="loading">Processing...</span>
                    </button>
                </div>
            </div>

            {{-- Guest Modal --}}
            <div x-show="showGuestModal" 
                 x-transition
                 class="fixed inset-0 flex items-center justify-center z-50">
                <div @click="closeGuestModal" 
                     class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300 ease-in-out"></div>

                <div class="relative bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md z-10 transform transition-all duration-300 ease-in-out">
                    <h3 class="text-2xl font-bold mb-6 text-gray-900 text-center">Almost There 🚀</h3>
                    <p class="text-gray-600 text-center mb-6">We just need your details to confirm your spot in the queue.</p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Your Name</label>
                            <input type="text" 
                                   x-model="guestName"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-lemon focus:ring-lemon p-3"
                                   placeholder="Enter your name"/>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Phone Number</label>
                            <input type="text" 
                                   x-model="guestPhone"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-lemon focus:ring-lemon p-3"
                                   placeholder="Enter your phone"/>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end space-x-3">
                        <button @click="closeGuestModal"
                                class="px-5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                            Cancel
                        </button>
                        <button @click="confirmGuestJoin"
                                :disabled="loading"
                                class="px-6 py-3 rounded-xl bg-lemon text-black font-bold hover:bg-yellow-500 shadow-md transition disabled:opacity-50">
                            <span x-show="!loading">Confirm & Join</span>
                            <span x-show="loading">Processing...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
@vite(['resources/js/booking-flow.js'])
@endpush
