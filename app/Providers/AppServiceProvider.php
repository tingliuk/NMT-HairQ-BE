<?php

namespace App\Providers;

use App\Models\Barber;
use App\Observers\BarberObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Barber::observe(BarberObserver::class);
    }
}
