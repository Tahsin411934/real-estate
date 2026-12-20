<?php
namespace Modules\AccessControl\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class AccessControlServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'AccessControl';
    protected string $nameLower = 'accesscontrol';
    protected array $providers = [RouteServiceProvider::class];

    public function register(): void { parent::register(); $this->app->scoped(AdminAccess::class); }
    public function boot(): void
    {
        parent::boot();

        Gate::define('access-admin', fn (User $user) => app(AdminAccess::class)->canEnter($user));
        Gate::define('manage-access', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'access.manage') && app(AdminAccess::class)->workspaceProjectId($user) === null);
        Gate::define('manage-project-team', fn (User $user) => app(AdminAccess::class)->projectIds($user,'team.manage') !== []);
    }
}
