<x-guest-layout>
    <div class="py-8 flex items-center justify-center">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="flex flex-col justify-center items-center">
                    <div class="w-16 h-16 mb-2 bg-lemon rounded-lg flex items-center justify-center">
                        <span class="px-4 text-white font-bold text-2xl">HQ</span>
                    </div>
                    <h1 class="text-charcoal text-4xl font-bold mb-2">HairQ</h1>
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
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="text-gray-600 underline text-sm hover:text-gray-900" href="{{ route('login') }}">
                        {{ __('Back to login') }}
                    </a>

                    <x-primary-button class="bg-lemon text-white px-6 py-3 rounded-lg font-medium hover:bg-citrus transition-colors duration-200 flex items-center space-x-2">
                        {{ __('Email Password Reset Link') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
