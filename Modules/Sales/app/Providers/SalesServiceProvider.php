<?php
namespace Modules\Sales\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class SalesServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Sales';
    protected string $nameLower = 'sales';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();
        Gate::define('view-contact-messages', fn (User $user) => (app(AdminAccess::class)->hasGlobal($user,'access.manage') && app(AdminAccess::class)->workspaceProjectId($user)===null) || app(AdminAccess::class)->projectIds($user,'bookings.view') !== []);

        Gate::define('view-bookings', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'bookings.view') !== []);
        Gate::define('view-agreements', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'sales.view') !== []);
        Gate::define('create-agreement', function (User $user, int $project) {
            foreach (['sales.view', 'sales.manage'] as $permission) {
                $ids = app(AdminAccess::class)->projectIds($user, $permission);
                if ($ids !== null && !in_array($project, $ids, true)) return false;
            }
            return true;
        });
    }
}
