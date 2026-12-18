<?php
namespace Modules\Projects\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class ProjectsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Projects';
    protected string $nameLower = 'projects';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();
        \Illuminate\Support\Facades\View::composer('components.admin.sidebar', function ($view) {
            $user = auth()->user();
            $access = app(AdminAccess::class);
            $view->with([
                'showPlannedPages' => $user && $access->hasGlobal($user, 'access.manage'),
                'activeProject' => $user ? $access->visibleProjects($user)->where('status', 'active')
                    ->orderBy('name')->orderBy('id')->first(['name', 'district']) : null,
            ]);
        });

        Gate::define('view-admin-inventory', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'inventory.view') !== []);
        Gate::define('view-admin-projects', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'projects.view') !== []);
        Gate::define('create-admin-project', function (User $user) {
            $access = app(AdminAccess::class);

            return $access->projectIds($user, 'projects.view') === null
                && $access->projectIds($user, 'projects.manage') === null;
        });
        Gate::define('update-admin-project', function (User $user, int $project) {
            $access = app(AdminAccess::class);

            foreach (['projects.view', 'projects.manage'] as $permission) {
                $ids = $access->projectIds($user, $permission);
                if ($ids !== null && ! in_array($project, $ids, true)) {
                    return false;
                }
            }

            return true;
        });
    }
}
