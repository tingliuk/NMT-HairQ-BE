<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center" style="background: linear-gradient(135deg, #f5eeda 0%, #f2e2b6 100%);">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="flex justify-center">
                    <div class="flex items-center space-x-2">
                        <div class="w-10 h-10 bg-gradient-to-r from-#c79408 to-#f2e2b6 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h1 class="text-3xl font-bold" style="color: #524f48;">HairQ</h1>
                    </div>
                </div>
                <h2 class="mt-6 text-center text-2xl font-bold tracking-tight" style="color: #524f48;">
                    Sign in to your account
                </h2>
                <p class="mt-2 text-center text-sm" style="color: #524f48;">
                    Welcome back to HairQ Barbershop Management
                </p>
            </div>
            <form class="mt-8 space-y-6" method="POST" action="{{ route('login') }}">
                @csrf

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" style="color: #524f48;" />
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div class="mt-4">
                    <x-input-label for="password" :value="__('Password')" style="color: #524f48;" />

                    <x-text-input id="password" class="block mt-1 w-full"
                                    type="password"
                                    name="password"
                                    required autocomplete="current-password" style="border-color: #c79408; color: #524f48;" />

                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <label for="remember_me" class="inline-flex items-center">
                        <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-#c79408 shadow-sm focus:ring-#c79408" name="remember">
                        <span class="ml-2 text-sm" style="color: #524f48;">{{ __('Remember me') }}</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="underline text-sm hover:text-gray-900" href="{{ route('password.request') }}" style="color: #c79408;">
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif
                </div>

                <div>
                    <x-primary-button class="w-full justify-center" style="background-color: #c79408; border-color: #c79408;">
                        {{ __('Log in') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
