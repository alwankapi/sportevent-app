<?php

namespace App\Providers;

use App\Models\Competition;
use App\Models\User;
use App\Policies\CoreMasterPolicy;
use App\Support\CoreAccess;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('components.layouts.public', function (ViewInstance $view): void {
            $openRegistrations = Competition::query()
                ->openForRegistration()
                ->with(['event', 'sport'])
                ->orderBy('registration_closes_at')
                ->limit(3)
                ->get();

            $view->with('openRegistrations', $openRegistrations);
        });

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
