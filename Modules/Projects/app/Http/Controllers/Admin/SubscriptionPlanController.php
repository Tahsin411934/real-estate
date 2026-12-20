<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionPlanController
{
    public function index()
    {
        return view('projects::subscription-plans.index');
    }

    public function data()
    {
        return DataTables::of(DB::table('subscription_plans'))
            ->editColumn('monthly_amount_minor', fn ($row) => 'BDT '.number_format($row->monthly_amount_minor / 100, 2))
            ->addColumn('duration',fn ($row)=>(int)$row->duration_months===1 ? '1 month free' : 'Monthly')
            ->editColumn('is_active', fn ($row) => view('components.admin.status-badge', ['active' => (bool) $row->is_active])->render())
            ->editColumn('features', fn ($row) => view('projects::subscription-plans.features', ['features'=>json_decode($row->features ?? '[]',true,512,JSON_THROW_ON_ERROR)])->render())
            ->addColumn('actions', fn ($row) => view('components.action-btn', ['editUrl' => route('platform.plans.edit', $row->id), 'editDialog'=>'subscription-plan-drawer', 'editLabel' => 'Edit subscription plan'])->render())
            ->rawColumns(['is_active', 'features', 'actions'])->toJson();
    }

    public function form(Request $request, ?int $plan = null)
    {
        $record = $plan ? DB::table('subscription_plans')->where('id', $plan)->first() : null;
        abort_if($plan && !$record, 404);
        if (!$request->expectsJson()) return redirect()->route('platform.plans.index', $plan ? ['edit'=>$plan] : ['create'=>1]);
        return response()->json(['data'=>$record ? ['name'=>$record->name,'monthly_amount'=>number_format($record->monthly_amount_minor/100,2,'.',''),'one_month_free'=>(int)$record->duration_months===1,'is_active'=>(bool)$record->is_active,'features'=>json_decode($record->features ?? '[]',true,512,JSON_THROW_ON_ERROR),'version'=>$record->lock_version] : null,'update_url'=>$record ? route('platform.plans.update',$record->id) : null]);
    }

    public function save(Request $request, ?int $plan = null)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $features=$request->input('features',[]);
        if (is_array($features)) $request->merge(['features'=>array_values(array_filter(array_map(fn ($feature)=>is_string($feature) ? trim($feature) : $feature,$features),fn ($feature)=>$feature!=='' && $feature!==null))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('subscription_plans', 'name')->ignore($plan)],
            'monthly_amount' => ['required', 'regex:/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/'],
            'is_active' => ['required', 'boolean'],
            'version' => [$plan ? 'required' : 'prohibited', 'integer', 'min:1'],
            'features' => ['sometimes','array','list','max:30'],
            'features.*' => ['required','string','max:200','distinct:ignore_case'],
            'one_month_free' => ['sometimes','boolean'],
        ]);
        [$whole, $fraction] = array_pad(explode('.', $data['monthly_amount']), 2, '');
        $fields = ['name' => $data['name'], 'monthly_amount_minor' => (int) $whole * 100 + (int) str_pad($fraction, 2, '0'), 'is_active' => $data['is_active'], 'updated_at' => now()];
        $fields['features']=json_encode($data['features'] ?? [],JSON_THROW_ON_ERROR);
        $fields['duration_months']=!empty($data['one_month_free']) ? 1 : null;
        if ($fields['duration_months'] && $fields['monthly_amount_minor']!==0) throw ValidationException::withMessages(['monthly_amount'=>'A one-month free plan must have a zero amount.']);
        try {
            DB::transaction(function () use ($plan, $data, $fields, $request) {
                $before = null;
                if ($plan) {
                    $before = DB::table('subscription_plans')->where('id', $plan)->lockForUpdate()->first();
                    abort_unless($before, 404);
                    if ((int) $before->lock_version !== (int) $data['version']) {
                        throw ValidationException::withMessages(['version' => 'This plan changed. Reopen it before saving.']);
                    }
                    DB::table('subscription_plans')->where('id', $plan)->update($fields + ['lock_version' => $before->lock_version + 1]);
                } else {
                    $plan = DB::table('subscription_plans')->insertGetId($fields + ['created_at' => now()]);
                }
                DB::table('access_activity_logs')->insert([
                    'actor_user_id' => $request->user()->id, 'action' => $before ? 'subscription.plan.updated' : 'subscription.plan.created',
                    'subject_type' => 'subscription_plan', 'subject_id' => $plan,
                    'details' => json_encode(['before' => $before, 'after' => $fields], JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);
            }, 3);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'This plan name is already in use.']);
        }
        return $request->expectsJson() ? response()->json(['message'=>'Subscription plan saved. Existing subscriptions keep their agreed rate and features.']) : redirect()->route('platform.plans.index')->with('status', 'Subscription plan saved. Existing project subscriptions keep their agreed rate.');
    }
}
