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
        // Register FCM Service as singleton for performance
        $this->app->singleton(\App\Services\FcmService::class, function ($app) {
            return new \App\Services\FcmService();
        });

        // Register Queue Service as singleton for performance
        $this->app->singleton(\App\Services\MqttService::class, function ($app) {
            return new \App\Services\MqttService();
        });

        // Register Queue MQTT Service as singleton for performance
        $this->app->singleton(\App\Services\QueueMqttService::class, function ($app) {
            return new \App\Services\QueueMqttService();
        });

        // Register Barber Availability Service as singleton for performance
        $this->app->singleton(\App\Services\BarberAvailabilityService::class, function ($app) {
            return new \App\Services\BarberAvailabilityService();
        });

        // Register Queue Service as singleton for performance
        $this->app->singleton(\App\Services\QueueService::class, function ($app) {
            return new \App\Services\QueueService(
                $app->make(\App\Services\QueueMqttService::class),
                $app->make(\App\Services\BarberAvailabilityService::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Barber::observe(BarberObserver::class);
    }
}
