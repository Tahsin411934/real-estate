<?php

namespace Modules\Projects\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            $firstDue=$trial ? $data['starts_on'] : ($data['first_due_on'] ?? null);
            if(!$firstDue) throw \Illuminate\Validation\ValidationException::withMessages(['first_due_on'=>'Choose the first payment due date for this paid plan.']);
            $project = DB::table('projects')->insertGetId([
                'name' => $data['name'], 'code' => $data['code'], 'slug' => $data['slug'],
                'district' => $data['district'] ?? null, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $admin = User::create(['name' => trim($data['first_name'].' '.$data['last_name']), 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
            DB::table('roles')->insertOrIgnore(['code'=>'subscription_project_admin','name'=>'Project Administrator','scope'=>'project']);
            $role = DB::table('roles')->where('code', 'subscription_project_admin')->first();
            if (!$role) {
                $roleId = DB::table('roles')->insertGetId(['code'=>'subscription_project_admin','name'=>'Project Administrator','scope'=>'project']);
            } else { $roleId = $role->id; }
            foreach (DB::table('permissions')->whereIn('code', [...AccessManagement::PROJECT_PERMISSIONS,'members.view','members.manage'])->pluck('id') as $permission) {
                DB::table('role_permissions')->insertOrIgnore(['role_id'=>$roleId,'permission_id'=>$permission]);
            }
            DB::table('user_project_roles')->insert(['user_id'=>$admin->id,'project_id'=>$project,'role_id'=>$roleId,'role_scope'=>'project']);
            DB::table('project_subscriptions')->insert([
                'project_id'=>$project,'admin_user_id'=>$admin->id,'admin_first_name'=>$data['first_name'],'admin_last_name'=>$data['last_name'],
                'phone'=>$data['phone'] ?? null,'monthly_amount_minor'=>$plan->monthly_amount_minor,
                'plan_id'=>$plan->id,'plan_name'=>$plan->name,
                'plan_features'=>$plan->features ?? '[]',
                'starts_on'=>$data['starts_on'],'first_due_on'=>$firstDue,'ends_on'=>$trial ? CarbonImmutable::parse($data['starts_on'])->addMonthNoOverflow()->toDateString() : null,'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->audit($actor, $project, 'tenant.created', ['admin_user_id'=>$admin->id]);
            return $project;
        }, 3);
    }

    public function accrue(int $project): void
    {
        DB::transaction(function () use ($project) {
            $subscription = DB::table('project_subscriptions')->where('project_id', $project)->lockForUpdate()->first();
            if (!$subscription) return;
            if((int)$subscription->monthly_amount_minor===0) return;
            $start = CarbonImmutable::parse($subscription->starts_on);
            $due = CarbonImmutable::parse($subscription->first_due_on);
            for ($month = 0; $month < 1200; $month++) {
                $period = $start->addMonthsNoOverflow($month);
                if ($period->toDateString() > today('Asia/Dhaka')->toDateString()) break;
                DB::table('project_subscription_invoices')->insertOrIgnore([
                    'subscription_id'=>$subscription->id,'period_on'=>$period->toDateString(),'due_on'=>$due->addMonthsNoOverflow($month)->toDateString(),
                    'amount_minor'=>$subscription->monthly_amount_minor,'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
        }, 3);
    }

    public function audit(User $actor, int $project, string $action, array $details): void
    {
        DB::table('access_activity_logs')->insert(['actor_user_id'=>$actor->id,'action'=>$action,'subject_type'=>'project','subject_id'=>$project,'details'=>json_encode($details, JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
}
