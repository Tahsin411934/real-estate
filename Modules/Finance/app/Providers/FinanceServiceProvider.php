<?php
namespace Modules\Finance\Providers;
use Illuminate\Support\Facades\Gate;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Nwidart\Modules\Support\ModuleServiceProvider;
class FinanceServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Finance';
    protected string $nameLower = 'finance';
    protected array $providers = [RouteServiceProvider::class];


    public function boot(): void
    {
        parent::boot();
        \Illuminate\Support\Facades\Blade::componentNamespace('Modules\\Finance\\View\\Components', 'finance');
        Gate::define('view-installments', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'installments.view') !== []);
        Gate::define('view-project-finance', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'finance.view') !== []);
        Gate::define('view-payments', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'payments.view') !== []);
        Gate::define('view-ledger', fn (User $user) => app(AdminAccess::class)->projectIds($user, 'ledger.view') !== []);
    }
}
