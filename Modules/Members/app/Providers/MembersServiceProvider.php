<?php
namespace Modules\Members\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class MembersServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Members';
    protected string $nameLower = 'members';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();

        Gate::define('view-members', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'members.view') || app(AdminAccess::class)->projectIds($user, 'members.view') !== []);
        Gate::define('manage-members', fn (User $user) => app(AdminAccess::class)->hasGlobal($user, 'members.manage') || app(AdminAccess::class)->projectIds($user, 'members.manage') !== []);
    }
}
