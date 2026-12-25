<?php

namespace Modules\DemoData\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class DemoDataServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'DemoData';
    protected string $nameLower = 'demodata';
    protected array $providers = [RouteServiceProvider::class];
    protected array $commands = [\Modules\DemoData\Console\Commands\RebuildProfessionalDemo::class,\Modules\DemoData\Console\Commands\ResetToSuperAdmin::class];

    protected function registerViews(): void
    {
        // This module provides CLI commands and seeders, without a web UI.
    }
}
