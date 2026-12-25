<?php

namespace Modules\Materials\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;

class MaterialsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Materials';
    protected string $nameLower = 'materials';
    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();
        Gate::define('view-materials', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'materials.view') !== []);
        Gate::define('request-materials', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'materials.request') !== []);
        Gate::define('approve-materials', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'materials.approve') !== []);
    }
}
