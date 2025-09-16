<?php

namespace App\Providers;

use App\Events\CustomerNotified;
use App\Events\CustomerCancelled;
use App\Events\PositionChanged;
use App\Listeners\SendCustomerNotifiedFCMNotification;
use App\Listeners\SendCustomerCancelledFCMNotification;
use App\Listeners\SendPositionChangedFCMNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        CustomerNotified::class => [
            SendCustomerNotifiedFCMNotification::class,
        ],
        CustomerCancelled::class => [
            SendCustomerCancelledFCMNotification::class,
        ],
        PositionChanged::class => [
            SendPositionChangedFCMNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
