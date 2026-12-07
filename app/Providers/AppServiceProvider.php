<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        // Role abilities (User::ABILITIES): @can('pos'), ->middleware('can:pos'), Gate::authorize('reports')
        Gate::before(function (User $user, string $ability) {
            if (array_key_exists($ability, User::ABILITIES)) {
                return $user->hasAbility($ability);
            }

            return null;
        });
    }
}
