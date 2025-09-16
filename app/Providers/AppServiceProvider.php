<?php

namespace App\Providers;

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
        $this->app->singleton(\App\Services\QueueService::class, function ($app) {
            return new \App\Services\QueueService();
        });

        // Register Queue Event Orchestrator as singleton for performance
        $this->app->singleton(\App\Orchestrators\QueueEventOrchestrator::class, function ($app) {
            return new \App\Orchestrators\QueueEventOrchestrator(
                $app->make(\App\Services\QueueService::class),
                $app->make(\App\Services\FcmService::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
