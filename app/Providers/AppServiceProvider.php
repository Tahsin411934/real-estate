<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AdminAccess::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user) => app(AdminAccess::class)->canEnter($user));
        Gate::define('manage-access', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'access.manage'));
        Gate::define('view-contact-messages', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'admin.access'));
        Gate::define('view-members', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'members.view'));
        Gate::define('manage-members', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'members.manage'));
        Gate::define('view-admin-inventory', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'inventory.view') !== []);
        Gate::define('view-bookings', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'bookings.view') !== []);
        Gate::define('view-agreements', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'sales.view') !== []);
        Gate::define('view-installments', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'installments.view') !== []);
        Gate::define('view-payments', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'payments.view') !== []);
        Gate::define('view-ledger', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'ledger.view') !== []);
        Gate::define('view-ownership', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'ownership.view') !== []);
        Gate::define('create-agreement', function (User $user, int $project) {
            foreach (['sales.view', 'sales.manage'] as $permission) {
                $ids = app(AdminAccess::class)->projectIds($user, $permission);
                if ($ids !== null && !in_array($project, $ids, true)) return false;
            }
            return true;
        });
        Gate::define('view-admin-projects', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'projects.view') !== []);
        Gate::define('create-admin-project', function (User $user) {
            $access = app(AdminAccess::class);

            return $access->projectIds($user, 'projects.view') === null
                && $access->projectIds($user, 'projects.manage') === null;
        });
        Gate::define('update-admin-project', function (User $user, int $project) {
            $access = app(AdminAccess::class);

            foreach (['projects.view', 'projects.manage'] as $permission) {
                $ids = $access->projectIds($user, $permission);
                if ($ids !== null && ! in_array($project, $ids, true)) {
                    return false;
                }
            }

            return true;
        });
    }
}
