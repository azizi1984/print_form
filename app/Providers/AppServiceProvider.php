<?php

namespace App\Providers;

use App\Models\DetailTemplate;
use App\Models\FooterTemplate;
use App\Models\HeaderTemplate;
use App\Models\ProfileTemplate;
use App\Policies\TemplatePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        // Register shared TemplatePolicy for all template models
        Gate::policy(HeaderTemplate::class, TemplatePolicy::class);
        Gate::policy(DetailTemplate::class, TemplatePolicy::class);
        Gate::policy(FooterTemplate::class, TemplatePolicy::class);
        Gate::policy(ProfileTemplate::class, TemplatePolicy::class);

        // Grant Super Admin full access across all gates and permissions
        Gate::before(function ($user, string $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('Super Admin') ? true : null;
        });

        // API & SSO Rate Limiters
        RateLimiter::for('api-login', function (Request $request) {
            $appCode = strtolower((string) $request->input('app_code', ''));

            return Limit::perMinute(10)->by($request->ip() . '|' . $appCode);
        });

        RateLimiter::for('api-check-login', function (Request $request) {
            $username = strtolower((string) $request->input('username', ''));
            $profileId = (string) $request->input('profile_id', '');

            return Limit::perMinute(10)->by($request->ip() . '|' . $username . '|' . $profileId);
        });

        RateLimiter::for('redirect-login', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
