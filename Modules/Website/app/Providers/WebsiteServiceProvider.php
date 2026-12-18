<?php

namespace Modules\Website\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class WebsiteServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Website';
    protected string $nameLower = 'website';
    protected array $providers = [RouteServiceProvider::class];

}
