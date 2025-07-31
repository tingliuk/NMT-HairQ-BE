<?php

namespace App\Providers;

use App\Policies\AdminPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('manageAdmins', [AdminPolicy::class, 'manageAdmins']);
        Gate::define('toggleStatus', [AdminPolicy::class, 'toggleStatus']);
    }
}
