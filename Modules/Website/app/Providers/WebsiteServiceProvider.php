<?php
namespace Modules\Website\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class WebsiteServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Website';
    protected string $nameLower = 'website';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();


    }
}
