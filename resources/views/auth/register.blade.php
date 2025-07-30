<x-guest-layout>
    <div class="py-2 flex items-center justify-center">
        <div class="max-w-md w-full">
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <div class="w-16 h-16 bg-lemon rounded-lg flex items-center justify-center">
                        <span class="px-4 text-white font-bold text-2xl">HQ</span>
                    </div>
                </div>
                <h1 class="text-charcoal text-4xl font-bold mb-2">HairQ</h1>
                <h2 class="text-charcoal text-2xl font-semibold mb-2">
                    Create your account
                </h2>
                <p class="text-gray-600 text-sm">
                    Join HairQ Barbershop Management System
                </p>
            </div>
            
            <div class="p-8">
                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <!-- Name -->
                    <div>
                        <x-input-label for="name" :value="__('Name')" class="text-charcoal mb-2" />
                        <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" 
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Email Address -->
                    <div>
                        <x-input-label for="email" :value="__('Email')" class="text-charcoal mb-2" />
                        <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" 
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Password -->
                    <div>
                        <x-input-label for="password" :value="__('Password')" class="text-charcoal mb-2" />
                        <x-text-input id="password" type="password" name="password" required autocomplete="new-password" 
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <x-input-label for="password_confirmation" :value="__('Confirm Password')" class="text-charcoal mb-2" />
                        <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" 
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <a class="text-sm text-gray-600 underline hover:text-gray-900" href="{{ route('login') }}">
                            {{ __('Already registered?') }}
                        </a>

                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                           {{ __('Register') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
