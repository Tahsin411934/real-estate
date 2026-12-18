<?php
namespace Modules\Ownership\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class OwnershipServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Ownership';
    protected string $nameLower = 'ownership';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();

        Gate::define('view-ownership', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'ownership.view') !== []);
    }
}
