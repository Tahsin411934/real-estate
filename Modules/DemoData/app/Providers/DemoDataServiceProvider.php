<?php
namespace Modules\DemoData\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class DemoDataServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'DemoData';
    protected string $nameLower = 'demodata';
    protected array $providers = [RouteServiceProvider::class];
    protected array $commands = [\Modules\DemoData\Console\Commands\RebuildProfessionalDemo::class];

    public function boot(): void
    {
        parent::boot();


    }
}
