<?php

namespace Modules\Construction\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ConstructionServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Construction';
    protected string $nameLower = 'construction';
    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();
        Gate::define('view-construction', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'construction.view') !== []);
    }
}
