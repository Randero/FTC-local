<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.clinic');
        Paginator::defaultSimpleView('vendor.pagination.clinic');

        // One gate per permission key: @can('patients.view'), $this->authorize('pharmacy.dispense'), middleware('can:...')
        foreach (Permissions::keys() as $key) {
            Gate::define($key, fn (User $user) => $user->hasPermission($key));
        }
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);
    }
}
