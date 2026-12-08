<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Providers;

use App\Models\Admin;
use App\Policies\AdminPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

// GRK AFRIDI
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Schema::defaultStringLength(191);
    }

    public function boot(): void
    {
        // Legacy HTTPS_MODE switch (was read with env() in register()).
        if (config('app.https_mode') === 'ON') {
            $this->app['url']->forceScheme('https');
        }

        // Authorisation rules used by $this->authorize('create', Admin::class) etc.
        Gate::policy(Admin::class, AdminPolicy::class);

        // Pagination links use the application's own design system.
        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination');
    }
}
