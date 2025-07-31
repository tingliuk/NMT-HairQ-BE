<x-guest-layout>
    <div class="py-4 flex items-center justify-center">
        <div class="max-w-md w-full">
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <div class="w-16 h-16 bg-lemon rounded-lg flex items-center justify-center">
                        <span class="px-4 text-white font-bold text-2xl">HQ</span>
                    </div>
                </div>
                <h1 class="text-charcoal text-4xl font-bold mb-2">HairQ</h1>
                <h2 class="text-charcoal text-2xl font-semibold mb-2">
                    Sign in to your account
                </h2>
                <p class="text-gray-600 text-sm">
                    Welcome back to HairQ Management
                </p>
            </div>
            
            <div class="rounded-xl shadow-lg p-8">
                <form class="space-y-3" method="POST" action="{{ route('login') }}">
                    @csrf

                    <!-- Email Address -->
                    <div>
                        <x-input-label for="email" :value="__('Email')" class="text-charcoal mb-2" />
                        <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus 
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Password -->
                    <div>
                        <x-input-label for="password" :value="__('Password')" class="text-charcoal mb-2" />
                        <x-text-input id="password" type="password" name="password" required
                                     class="w-full p-3 mb-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between">
                        <label for="remember_me" class="inline-flex items-center">
                            <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-lemon shadow-sm focus:ring-lemon" name="remember">
                            <span class="ml-2 text-sm text-charcoal">{{ __('Remember me') }}</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a class="text-sm text-gray-600 underline hover:text-gray-900 transition-colors duration-200" href="{{ route('password.request') }}">
                                {{ __('Forgot your password?') }}
                            </a>
                        @endif
                    </div>

                    <div>
                        <button type="submit" class="w-full bg-lemon hover:bg-citrus text-white py-3 px-4 rounded-lg font-medium transition-colors duration-200 flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-arrow-right-to-bracket mr-3"></i>    
                        {{ __('Log in') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
