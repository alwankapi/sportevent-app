<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\CoreMasterPolicy;
use App\Support\CoreAccess;
use Illuminate\Http\Middleware\TrustProxies;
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
        $this->configureTrustedProxies();

        foreach (CoreAccess::MODELS as $model) {
            Gate::policy($model, CoreMasterPolicy::class);
        }
        Gate::define('platform.dashboard.view', fn (User $user): bool => $user->hasRole('super_admin') && $user->hasPermission('platform.dashboard.view'));
    }

    /**
     * Trust the reverse proxies listed in TRUSTED_PROXIES so client IPs and HTTPS are detected correctly.
     */
    private function configureTrustedProxies(): void
    {
        /** @var list<string> $proxies */
        $proxies = config('app.trusted_proxies', []);

        if ($proxies === []) {
            return;
        }

        TrustProxies::at($proxies === ['*'] ? '*' : $proxies);
    }
}
