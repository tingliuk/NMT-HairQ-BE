<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center" style="background: linear-gradient(135deg, #f5eeda 0%, #f2e2b6 100%);">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="flex justify-center">
                    <div class="flex items-center space-x-2">
                        <div class="w-10 h-10 bg-gradient-to-r from-#c79408 to-#f2e2b6 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 8A6 6 0 006 8c0 7-3 9-3 9s3 2 3 9a6 6 0 006-6zM5.5 8a2.5 2.5 0 115 0 2.5 2.5 0 01-5 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <h1 class="text-3xl font-bold" style="color: #524f48;">HairQ</h1>
                    </div>
                </div>
                <h2 class="mt-6 text-center text-2xl font-bold tracking-tight" style="color: #524f48;">
                    Reset Password
                </h2>
                <p class="mt-2 text-center text-sm" style="color: #524f48;">
                    Enter your new password below
                </p>
            </div>

            <form class="mt-8 space-y-6" method="POST" action="{{ route('password.store') }}">
                @csrf

                <!-- Password Reset Token -->
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" style="color: #524f48;" />
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div class="mt-4">
                    <x-input-label for="password" :value="__('Password')" style="color: #524f48;" />
                    <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Confirm Password -->
                <div class="mt-4">
                    <x-input-label for="password_confirmation" :value="__('Confirm Password')" style="color: #524f48;" />
                    <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="underline text-sm hover:text-gray-900" href="{{ route('login') }}" style="color: #c79408;">
                        {{ __('Back to login') }}
                    </a>

                    <x-primary-button style="background-color: #c79408; border-color: #c79408;">
                        {{ __('Reset Password') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
