<?php

namespace App\Providers;

use App\Models\DetailTemplate;
use App\Models\FooterTemplate;
use App\Models\HeaderTemplate;
use App\Models\ProfileTemplate;
use App\Policies\TemplatePolicy;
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
        // Register shared TemplatePolicy for all template models
        Gate::policy(HeaderTemplate::class, TemplatePolicy::class);
        Gate::policy(DetailTemplate::class, TemplatePolicy::class);
        Gate::policy(FooterTemplate::class, TemplatePolicy::class);
        Gate::policy(ProfileTemplate::class, TemplatePolicy::class);

        // Grant Super Admin full access across all gates and permissions
        Gate::before(function ($user, string $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('Super Admin') ? true : null;
        });
    }
}
