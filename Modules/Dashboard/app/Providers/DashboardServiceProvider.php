<?php
namespace Modules\Dashboard\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class DashboardServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Dashboard';
    protected string $nameLower = 'dashboard';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();


    }
}
