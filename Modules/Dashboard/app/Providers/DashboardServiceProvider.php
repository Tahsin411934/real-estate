<?php

namespace Modules\Dashboard\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class DashboardServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Dashboard';
    protected string $nameLower = 'dashboard';
    protected array $providers = [RouteServiceProvider::class];

    public function boot(): void
    {
        parent::boot();
        \Illuminate\Support\Facades\View::composer('components.admin.sidebar',function ($view) {
            if(!auth()->user())return;
            $context=app(\Modules\Dashboard\Services\ProjectContext::class);
            $project=$context->current(auth()->user());
            $view->with('activeDashboardProject',$project)->with('activeDashboardRole',$project ? $context->role(auth()->user(),$project->id) : null);
            $view->with('sidebarProjectPhoto',$project ? \Illuminate\Support\Facades\DB::table('project_images')->where('project_id',$project->id)->orderByDesc('is_cover')->orderBy('sort_order')->orderBy('id')->value('id') : null);
        });
    }

}
