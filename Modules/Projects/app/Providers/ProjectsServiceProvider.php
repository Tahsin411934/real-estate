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
        \Illuminate\Support\Facades\View::composer(['components.admin.sidebar','components.admin.layout'], function ($view) {
            $user=auth()->user();$access=app(AdminAccess::class);
            if (!$user || !$access->hasGlobal($user,'access.manage')) return;
            $id=$access->workspaceProjectId($user);
            $view->with('platformWorkspace',$id ? \Illuminate\Support\Facades\DB::table('projects')->where('id',$id)->first(['id','name','code']) : null);
            if ($view->name()==='components.admin.sidebar') $view->with('platformProjects',\Illuminate\Support\Facades\DB::table('projects')->orderBy('name')->get(['id','name','code']));
        });
        \Illuminate\Support\Facades\View::composer('components.admin.layout', function ($view) {
            $user=auth()->user();
            if (!$user || !\Illuminate\Support\Facades\Schema::hasTable('project_subscriptions')) return;
            $subscriptions=\Illuminate\Support\Facades\DB::table('project_subscriptions as s')->join('projects as p','p.id','=','s.project_id')->where('s.admin_user_id',$user->id)->get(['s.id','s.project_id','s.ends_on','p.name']);
            foreach ($subscriptions as $subscription) {
                app(\Modules\Projects\Services\ProjectSubscription::class)->accrue($subscription->project_id);
                $subscription->ends_on=\Illuminate\Support\Facades\DB::table('project_subscriptions')->where('id',$subscription->id)->value('ends_on');
                $subscription->due_minor=\Illuminate\Support\Facades\DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->whereNull('paid_at')->where('due_on','<=',today('Asia/Dhaka')->toDateString())->sum('amount_minor');
            }
            $view->with('projectSubscriptionNotices',$subscriptions->filter(fn ($s)=>$s->due_minor>0 || ($s->ends_on && $s->ends_on<=today('Asia/Dhaka')->toDateString())));
        });
        \Illuminate\Support\Facades\View::composer('components.admin.sidebar', function ($view) {
            $user = auth()->user();
            $access = app(AdminAccess::class);
            $view->with([
                'showPlannedPages' => $user && $access->hasGlobal($user, 'access.manage') && $access->workspaceProjectId($user) === null,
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
