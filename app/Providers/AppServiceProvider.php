<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\CoreMasterPolicy;
use App\Support\CoreAccess;
use Illuminate\Support\Facades\Gate;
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
        foreach (CoreAccess::MODELS as $model) {
            Gate::policy($model, CoreMasterPolicy::class);
        }
        Gate::define('platform.dashboard.view', fn (User $user): bool => $user->hasRole('super_admin') && $user->hasPermission('platform.dashboard.view'));
    }
}
