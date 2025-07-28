<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center" style="background: linear-gradient(135deg, #f5eeda 0%, #f2e2b6 100%);">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="flex justify-center">
                    <div class="flex items-center space-x-2">
                        <div class="w-10 h-10 bg-gradient-to-r from-#c79408 to-#f2e2b6 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <h1 class="text-3xl font-bold" style="color: #524f48;">HairQ</h1>
                    </div>
                </div>
                <h2 class="mt-6 text-center text-2xl font-bold tracking-tight" style="color: #524f48;">
                    Forgot your password?
                </h2>
                <p class="mt-2 text-center text-sm" style="color: #524f48;">
                    No problem. Just let us know your email address and we will email you a password reset link.
                </p>
            </div>

            <!-- Session Status -->
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form class="mt-8 space-y-6" method="POST" action="{{ route('password.email') }}">
                @csrf

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" style="color: #524f48;" />
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus style="border-color: #c79408; color: #524f48;" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="underline text-sm hover:text-gray-900" href="{{ route('login') }}" style="color: #c79408;">
                        {{ __('Back to login') }}
                    </a>

                    <x-primary-button style="background-color: #c79408; border-color: #c79408;">
                        {{ __('Email Password Reset Link') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
