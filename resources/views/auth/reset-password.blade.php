<x-guest-layout>
    <div class="py-4 flex items-center justify-center">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="flex flex-col justify-center items-center">
                    <div class="w-16 h-16 mb-2 bg-lemon rounded-lg flex items-center justify-center">
                        <span class="px-4 text-white font-bold text-2xl">HQ</span>
                    </div>
                    <h1 class="text-charcoal text-4xl font-bold mb-2">HairQ</h1>
                </div>
                <h2 class="mt-6 text-charcoal text-center text-2xl font-bold tracking-tight">
                    Reset Password
                </h2>
                <p class="mt-2 text-gray-600 text-center text-sm">
                    Enter your new password below
                </p>
            </div>

            <form class="mt-8 space-y-6" method="POST" action="{{ route('password.store') }}">
                @csrf

                <!-- Password Reset Token -->
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div class="mt-4">
                    <x-input-label for="password" :value="__('Password')" />
                    <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Confirm Password -->
                <div class="mt-4">
                    <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                    <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="underline text-gray-600 text-sm hover:text-gray-900" href="{{ route('login') }}" >
                        {{ __('Back to login') }}
                    </a>

                    <x-primary-button class="bg-lemon text-white px-6 py-3 rounded-lg font-medium hover:bg-citrus transition-colors duration-200 flex items-center space-x-2">
                        {{ __('Reset Password') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
