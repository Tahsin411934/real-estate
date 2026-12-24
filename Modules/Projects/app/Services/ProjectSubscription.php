<?php

namespace Modules\Projects\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AccessManagement;

class ProjectSubscription
{
    public function create(array $data, User $actor): int
    {
        return DB::transaction(function () use ($data, $actor) {
            $plan = DB::table('subscription_plans')->where('id', $data['plan_id'])->lockForUpdate()->first();
            if (!$plan || !$plan->is_active) {
                throw \Illuminate\Validation\ValidationException::withMessages(['plan_id'=>'Choose an active subscription plan.']);
            }
            $trial=(int)$plan->duration_months===1 && (int)$plan->monthly_amount_minor===0;
            $amount=SubscriptionRate::agreed($plan,$data['monthly_amount'] ?? null);
            $demoUntil=$data['free_demo_until'] ?? null;
            if($demoUntil && $demoUntil >= $data['starts_on']) throw ValidationException::withMessages(['starts_on'=>'Subscription billing must start after the free demo ends.']);
            if($demoUntil && CarbonImmutable::parse($demoUntil)->addDay()->toDateString()!==$data['starts_on']) throw ValidationException::withMessages(['starts_on'=>'Set subscription billing to the day immediately after the free demo ends.']);
            $firstDue=$trial ? $data['starts_on'] : ($data['first_due_on'] ?? null);
            if(!$firstDue) throw \Illuminate\Validation\ValidationException::withMessages(['first_due_on'=>'Choose the first payment due date for this paid plan.']);
            $project = DB::table('projects')->insertGetId([
                'name' => $data['name'], 'code' => $data['code'], 'slug' => $data['slug'],
                'district' => $data['district'] ?? null, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
                'address' => $data['location'] ?? null, 'total_land_shares' => $data['share_number'] ?? null,
            ]);
            $admin = User::create(['name' => trim($data['first_name'].' '.$data['last_name']), 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
            $roleId=DB::table('roles')->insertGetId(['code'=>'project_'.$project.'_administrator','name'=>'Project Administrator','scope'=>'project','project_id'=>$project,'is_protected'=>true]);
            foreach (DB::table('permissions')->whereIn('code', [...AccessManagement::PROJECT_PERMISSIONS,'members.view','members.manage'])->pluck('id') as $permission) {
                DB::table('role_permissions')->insertOrIgnore(['role_id'=>$roleId,'permission_id'=>$permission]);
            }
            DB::table('user_project_roles')->insert(['user_id'=>$admin->id,'project_id'=>$project,'role_id'=>$roleId,'role_scope'=>'project']);
            \Modules\AccessControl\Services\ProjectRoles::defaults($project);
            $subscriptionId=DB::table('project_subscriptions')->insertGetId([
                'project_id'=>$project,'admin_user_id'=>$admin->id,'admin_first_name'=>$data['first_name'],'admin_last_name'=>$data['last_name'],
                'phone'=>$data['phone'] ?? null,'monthly_amount_minor'=>$amount,'free_demo_until'=>$demoUntil,
                'plan_id'=>$plan->id,'plan_name'=>$plan->name,
                'plan_features'=>$plan->features ?? '[]',
                'starts_on'=>$data['starts_on'],'first_due_on'=>$firstDue,'ends_on'=>$trial ? ($demoUntil ? CarbonImmutable::parse($demoUntil)->addDay()->toDateString() : CarbonImmutable::parse($data['starts_on'])->addMonthNoOverflow()->toDateString()) : null,'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->ensureTerm(DB::table('project_subscriptions')->where('id',$subscriptionId)->first());
            $this->audit($actor, $project, 'tenant.created', ['admin_user_id'=>$admin->id]);
            return $project;
        }, 3);
    }

    public function accrue(int $project): void
    {
        DB::transaction(function () use ($project) {
            $subscription = DB::table('project_subscriptions')->where('project_id', $project)->lockForUpdate()->first();
            if (!$subscription) return;
            $this->ensureTerm($subscription);
            $today=today('Asia/Dhaka')->toDateString();
            $terms=DB::table('project_subscription_terms')->where('subscription_id',$subscription->id)->whereNull('cancelled_at')->orderBy('starts_on')->orderBy('id')->get();
            $current=null;
            foreach($terms as $term) {
                if($term->starts_on>$today) continue;
                $current=$term;
                if((int)$term->monthly_amount_minor===0) continue;
                $start=CarbonImmutable::parse($term->starts_on);$due=CarbonImmutable::parse($term->first_due_on);
                for($month=0;$month<1200;$month++) {
                    $period=$start->addMonthsNoOverflow($month)->toDateString();
                    if($period>$today || ($term->billing_until && $period>=$term->billing_until) || ($term->ends_on && $period>=$term->ends_on)) break;
                    DB::table('project_subscription_invoices')->insertOrIgnore([
                        'subscription_id'=>$subscription->id,'term_id'=>$term->id,'plan_name'=>$term->plan_name,
                        'period_on'=>$period,'due_on'=>$due->addMonthsNoOverflow($month)->toDateString(),
                        'amount_minor'=>$term->monthly_amount_minor,'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
            }
            $billingStart=$current && (int)$current->monthly_amount_minor===0 && $subscription->free_demo_until ? $subscription->starts_on : $current?->starts_on;
            if($current && ($subscription->billing_starts_on!==$billingStart || (int)$subscription->plan_id!==(int)$current->plan_id || $subscription->plan_name!==$current->plan_name)) {
                DB::table('project_subscriptions')->where('id',$subscription->id)->update([
                    'plan_id'=>$current->plan_id,'plan_name'=>$current->plan_name,'plan_features'=>$current->plan_features,
                    'monthly_amount_minor'=>$current->monthly_amount_minor,'billing_starts_on'=>$billingStart,
                    'first_due_on'=>$current->first_due_on,'ends_on'=>$current->ends_on,'version'=>DB::raw('version + 1'),'updated_at'=>now(),
                ]);
            }
        }, 3);
    }

    private function ensureTerm(object $s): void
    {
        if(DB::table('project_subscription_terms')->where('subscription_id',$s->id)->exists()) return;
        $id=DB::table('project_subscription_terms')->insertGetId([
            'subscription_id'=>$s->id,'plan_id'=>$s->plan_id,'plan_name'=>$s->plan_name,'plan_features'=>$s->plan_features,
            'monthly_amount_minor'=>$s->monthly_amount_minor,'starts_on'=>($s->free_demo_until && $s->ends_on) ? min(today('Asia/Dhaka')->toDateString(),$s->starts_on) : $s->starts_on,'first_due_on'=>$s->first_due_on,
            'ends_on'=>$s->ends_on,'reason'=>'Original subscription','created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('project_subscriptions')->where('id',$s->id)->update(['billing_starts_on'=>$s->starts_on]);
        DB::table('project_subscription_invoices')->where('subscription_id',$s->id)->whereNull('term_id')->update(['term_id'=>$id,'plan_name'=>$s->plan_name]);
    }

    public function nextChangeDate(object $s): string
    {
        $today=CarbonImmutable::today('Asia/Dhaka');
        if((int)$s->monthly_amount_minor===0) return $s->ends_on && $s->ends_on>$today->toDateString() ? $s->ends_on : $today->toDateString();
        $start=CarbonImmutable::parse($s->billing_starts_on ?? $s->starts_on);
        if($start->toDateString()>$today->toDateString()) return $start->toDateString();
        $months=max(0,($today->year-$start->year)*12+$today->month-$start->month);
        $next=$start->addMonthsNoOverflow($months);
        if($next->toDateString()<=$today->toDateString())$next=$start->addMonthsNoOverflow($months+1);
        return $next->toDateString();
    }

    public function changePlan(int $project, array $data, User $actor): void
    {
        DB::transaction(function () use ($project,$data,$actor) {
            $s=DB::table('project_subscriptions')->where('project_id',$project)->lockForUpdate()->first();abort_unless($s,404);
            $this->accrue($project);
            $s=DB::table('project_subscriptions')->where('id',$s->id)->first();
            $this->checkVersion($s,$data['version']);
            $today=today('Asia/Dhaka')->toDateString();
            if(DB::table('project_subscription_terms')->where('subscription_id',$s->id)->whereNull('cancelled_at')->whereNotNull('created_by')->where('starts_on','>',$today)->exists()) throw ValidationException::withMessages(['plan_id'=>'Cancel the pending plan change before scheduling another plan.']);
            $plan=DB::table('subscription_plans')->where('id',$data['plan_id'])->lockForUpdate()->first();
            if(!$plan || !$plan->is_active || (int)$plan->monthly_amount_minor<=0) throw ValidationException::withMessages(['plan_id'=>'Choose an active paid plan. A free trial cannot be renewed.']);
            $amount=SubscriptionRate::agreed($plan,$data['monthly_amount'] ?? null);
            if((int)$plan->id===(int)$s->plan_id && $amount===(int)$s->monthly_amount_minor && $plan->name===$s->plan_name && json_decode($plan->features ?? '[]',true)===json_decode($s->plan_features ?? '[]',true)) throw ValidationException::withMessages(['plan_id'=>'This project already uses this plan and rate.']);
            if($data['timing']==='now' && (int)$s->monthly_amount_minor>0) throw ValidationException::withMessages(['timing'=>'Paid plan changes start next billing cycle to avoid duplicate charges.']);
            $effective=$data['timing']==='now' ? $today : $this->nextChangeDate($s);
            if($effective<$s->starts_on && !$s->free_demo_until) throw ValidationException::withMessages(['timing'=>'The subscription has not started yet.']);
            DB::table('project_subscription_terms')->where('subscription_id',$s->id)->whereNull('cancelled_at')->whereNull('billing_until')->update(['billing_until'=>$effective,'updated_at'=>now()]);
            $term=DB::table('project_subscription_terms')->insertGetId([
                'subscription_id'=>$s->id,'plan_id'=>$plan->id,'plan_name'=>$plan->name,'plan_features'=>$plan->features,
                'monthly_amount_minor'=>$amount,'starts_on'=>$effective,'first_due_on'=>$effective,
                'created_by'=>$actor->id,'reason'=>$data['reason'],'created_at'=>now(),'updated_at'=>now(),
            ]);
            DB::table('project_subscriptions')->where('id',$s->id)->increment('version');
            if($data['timing']==='now') DB::table('project_subscriptions')->where('id',$s->id)->update(['free_demo_until'=>null]);
            $this->audit($actor,$project,'subscription.plan_changed',['term_id'=>$term,'from_plan'=>$s->plan_name,'to_plan'=>$plan->name,'effective_on'=>$effective,'monthly_amount_minor'=>$amount,'reason'=>$data['reason']]);
            $this->accrue($project);
        },3);
    }

    public function cancelPending(int $project, int $version, User $actor): void
    {
        DB::transaction(function () use ($project,$version,$actor) {
            $s=DB::table('project_subscriptions')->where('project_id',$project)->lockForUpdate()->first();abort_unless($s,404);
            $this->checkVersion($s,$version);
            $term=DB::table('project_subscription_terms')->where('subscription_id',$s->id)->whereNull('cancelled_at')->where('starts_on','>',today('Asia/Dhaka')->toDateString())->orderByDesc('id')->first();
            if(!$term || !$term->created_by) throw ValidationException::withMessages(['plan_id'=>'There is no pending plan change to cancel.']);
            DB::table('project_subscription_terms')->where('id',$term->id)->update(['cancelled_at'=>now(),'updated_at'=>now()]);
            DB::table('project_subscription_terms')->where('subscription_id',$s->id)->whereNull('cancelled_at')->where('billing_until',$term->starts_on)->update(['billing_until'=>null,'updated_at'=>now()]);
            DB::table('project_subscriptions')->where('id',$s->id)->increment('version');
            $this->audit($actor,$project,'subscription.plan_change_cancelled',['term_id'=>$term->id]);
        },3);
    }

    public function setAccess(int $project, array $data, User $actor): void
    {
        DB::transaction(function () use ($project,$data,$actor) {
            $s=DB::table('project_subscriptions')->where('project_id',$project)->lockForUpdate()->first();abort_unless($s,404);
            $this->checkVersion($s,$data['version']);
            DB::table('project_subscriptions')->where('id',$s->id)->update(['is_suspended'=>$data['access']==='suspended','access_note'=>$data['reason'],'version'=>$s->version+1,'updated_at'=>now()]);
            $this->audit($actor,$project,'subscription.access_changed',['access'=>$data['access'],'reason'=>$data['reason']]);
        },3);
    }

    private function checkVersion(object $s, int|string $version): void
    {
        if((int)$s->version!==(int)$version)throw ValidationException::withMessages(['version'=>'This subscription changed in another session. Reload and try again.']);
    }

    public function audit(User $actor, int $project, string $action, array $details): void
    {
        DB::table('access_activity_logs')->insert(['actor_user_id'=>$actor->id,'action'=>$action,'subject_type'=>'project','subject_id'=>$project,'details'=>json_encode($details, JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
}
