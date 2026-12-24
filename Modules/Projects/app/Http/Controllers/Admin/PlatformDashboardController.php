<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Projects\Services\ProjectSubscription;
use Yajra\DataTables\Facades\DataTables;

class PlatformDashboardController
{
    public function __invoke(ProjectSubscription $billing)
    {
        $this->refresh($billing);
        $today=today('Asia/Dhaka')->toDateString();
        $month=CarbonImmutable::now('Asia/Dhaka')->startOfMonth();
        $due=DB::table('project_subscription_invoices')->whereNull('paid_at')->where('amount_minor','>',0)->where('due_on','<=',$today);
        $paid=DB::table('project_subscription_invoices')->whereNotNull('paid_at');
        return view('projects::platform.dashboard',[
            'projectCount'=>DB::table('projects')->count(),
            'runningCount'=>DB::table('projects')->where('status','active')->count(),
            'subscriptionCount'=>DB::table('project_subscriptions')->where('is_suspended',false)->where(fn ($q)=>$q->where('free_demo_until','>=',$today)->orWhere(fn ($paid)=>$paid->where('starts_on','<=',$today)->where(fn ($end)=>$end->whereNull('ends_on')->orWhere('ends_on','>',$today))))->count(),
            'planCount'=>DB::table('subscription_plans')->where('is_active',true)->count(),
            'dueMinor'=>(clone $due)->sum('amount_minor'),
            'dueProjects'=>(clone $due)->distinct()->count('subscription_id'),
            'collectedMinor'=>(clone $paid)->where('paid_at','>=',$month->utc()->toDateTimeString())->where('paid_at','<',$month->addMonth()->utc()->toDateTimeString())->sum('amount_minor'),
            'allTimeMinor'=>(clone $paid)->sum('amount_minor'),
            'upcomingCount'=>$this->renewals()->count(),
            'expiredCount'=>DB::table('project_subscriptions')->whereNotNull('ends_on')->where('ends_on','<=',$today)->count(),
        ]);
    }

    public function data(string $kind, ProjectSubscription $billing)
    {
        $this->refresh($billing);
        if($kind==='renewals') {
            return DataTables::of($this->renewals())->addColumn('actions',fn ($row)=>$this->actions($row->project_id))->rawColumns(['actions'])->toJson();
        }
        $query=DB::table('project_subscription_invoices as i')->join('project_subscriptions as s','s.id','=','i.subscription_id')->join('projects as p','p.id','=','s.project_id')->join('users as u','u.id','=','s.admin_user_id');
        if($kind==='dues') {
            $query->whereNull('i.paid_at')->where('i.amount_minor','>',0)->where('i.due_on','<=',today('Asia/Dhaka')->toDateString())
                ->groupBy('s.project_id','p.name','u.email')->select('s.project_id','p.name as project_name','u.email')->selectRaw('SUM(i.amount_minor) as amount_minor, MIN(i.due_on) as due_on');
        } else {
            $query->whereNotNull('i.paid_at')->select('s.project_id','p.name as project_name','u.email','i.period_on','i.amount_minor','i.paid_at','i.payment_reference');
        }
        return DataTables::of($query)->editColumn('amount_minor',fn ($row)=>'BDT '.number_format($row->amount_minor/100,2))
            ->addColumn('actions',fn ($row)=>$this->actions($row->project_id))->rawColumns(['actions'])->toJson();
    }

    private function refresh(ProjectSubscription $billing): void
    {
        DB::table('project_subscriptions')->orderBy('id')->chunkById(100,function ($rows) use ($billing) {foreach($rows as $row)$billing->accrue($row->project_id);});
    }

    private function renewals(): \Illuminate\Support\Collection
    {
        $today=CarbonImmutable::today('Asia/Dhaka');$until=$today->addDays(7);
        $paid=DB::table('project_subscription_invoices')->whereNotNull('paid_at')->whereBetween('due_on',[$today->toDateString(),$until->toDateString()])->get(['subscription_id','due_on'])->mapWithKeys(fn ($row)=>[$row->subscription_id.'|'.$row->due_on=>true]);
        $pending=DB::table('project_subscription_terms')->whereNull('cancelled_at')->where('starts_on','>',$today->toDateString())->orderBy('starts_on')->get()->unique('subscription_id')->keyBy('subscription_id');
        return DB::table('project_subscriptions as s')->join('projects as p','p.id','=','s.project_id')->join('users as u','u.id','=','s.admin_user_id')->get(['s.*','p.name as project_name','u.email'])->map(function ($row) use ($today,$until,$paid,$pending) {
            $change=$pending->get($row->id);
            if($change && $change->created_by) {
                $next=CarbonImmutable::parse($change->starts_on);$type='Plan change: '.$change->plan_name;
            } elseif($row->ends_on) {
                $next=CarbonImmutable::parse($row->ends_on);$type='Free plan expires';
            } else {
                $anchor=CarbonImmutable::parse($row->first_due_on);
                $months=max(0,($today->year-$anchor->year)*12+$today->month-$anchor->month);
                $next=$anchor->addMonthsNoOverflow($months);
                if($next->toDateString()<=$today->toDateString())$next=$anchor->addMonthsNoOverflow(++$months);
                if($paid->has($row->id.'|'.$next->toDateString()))$next=$anchor->addMonthsNoOverflow($months+1);
                $type='Subscription renewal';
            }
            if($next->toDateString()<=$today->toDateString() || $next->toDateString()>$until->toDateString())return null;
            return (object)['project_id'=>$row->project_id,'project_name'=>$row->project_name,'email'=>$row->email,'event'=>$type,'due_on'=>$next->toDateString(),'amount'=>($change && $change->created_by) ? 'BDT '.number_format($change->monthly_amount_minor/100,2) : ($row->ends_on ? 'No automatic charge' : 'BDT '.number_format($row->monthly_amount_minor/100,2))];
        })->filter()->sortBy('due_on')->values();
    }

    private function actions(int $project): string
    {
        return view('components.action-btn',['viewUrl'=>route('platform.projects.show',$project),'viewLabel'=>'View project subscription'])->render();
    }
}
