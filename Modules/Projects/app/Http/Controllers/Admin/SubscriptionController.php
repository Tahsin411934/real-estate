<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Projects\Services\ProjectSubscription;
use Modules\Projects\Services\SubscriptionRate;
use Modules\Ownership\Services\PropertyOwnership;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionController
{
    public function index()
    {
        return view('projects::subscriptions.index');
    }

    public function create()
    {
        return view('projects::subscriptions.create', ['plans'=>DB::table('subscription_plans')->where('is_active',true)->orderBy('monthly_amount_minor')->orderBy('name')->get(['id','name','monthly_amount_minor','features','duration_months'])]);
    }

    public function data(ProjectSubscription $subscriptions)
    {
        DB::table('project_subscriptions')->orderBy('id')->chunkById(100,function ($rows) use ($subscriptions) {
            foreach($rows as $row) $subscriptions->accrue($row->project_id);
        });
        $due=DB::table('project_subscription_invoices')->whereNull('paid_at')->where('due_on','<=',today('Asia/Dhaka')->toDateString())->groupBy('subscription_id')->select('subscription_id')->selectRaw('SUM(amount_minor) as due_minor');
        $query=DB::table('projects as p')->leftJoin('project_subscriptions as s','s.project_id','=','p.id')->leftJoin('users as u','u.id','=','s.admin_user_id')->leftJoinSub($due,'dues',fn ($join)=>$join->on('dues.subscription_id','=','s.id'))->select('p.id','p.code','p.name','p.district','p.address','p.total_land_shares','u.email','s.starts_on','s.free_demo_until','s.phone','s.monthly_amount_minor','s.plan_name')->selectRaw('COALESCE(dues.due_minor,0) as due_minor');
        return DataTables::of($query)
            ->addColumn('monthly_subscription',fn ($row)=>$row->monthly_amount_minor!==null ? 'BDT '.number_format($row->monthly_amount_minor/100,2) : 'Not configured')
            ->editColumn('email',fn ($row)=>$row->email ?: 'Not onboarded')
            ->editColumn('total_land_shares',fn ($row)=>$row->total_land_shares===null ? 'Not configured' : rtrim(rtrim(number_format((float)$row->total_land_shares,4,'.',','),'0'),'.'))
            ->editColumn('due_minor',fn ($row)=>'BDT '.number_format($row->due_minor/100,2))
            ->addColumn('actions',fn ($row)=>view('projects::subscriptions.actions',['project'=>$row])->render())
            ->rawColumns(['actions'])->toJson();
    }

    public function invoiceData(int $project, ProjectSubscription $subscriptions)
    {
        $subscription=DB::table('project_subscriptions')->where('project_id',$project)->first();abort_unless($subscription,404);
        $subscriptions->accrue($project);
        return DataTables::of(DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id))
            ->editColumn('amount_minor',fn ($row)=>'BDT '.number_format($row->amount_minor/100,2))
            ->addColumn('status',fn ($row)=>view('components.admin.status-badge',['active'=>$row->paid_at!==null,'activeLabel'=>'Paid','inactiveLabel'=>$row->due_on<=today('Asia/Dhaka')->toDateString() ? 'Due' : 'Upcoming'])->render())
            ->addColumn('actions',fn ($row)=>$row->paid_at ? '' : view('components.action-btn',['editUrl'=>route('platform.projects.payment',[$project,$row->id]),'editLabel'=>'Record subscription payment'])->render())
            ->rawColumns(['status','actions'])->toJson();
    }

    public function paymentForm(int $project, int $invoice)
    {
        $subscription=DB::table('project_subscriptions')->where('project_id',$project)->first();abort_unless($subscription,404);
        $record=DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->where('id',$invoice)->first();abort_unless($record,404);
        return view('projects::subscriptions.payment',['project'=>DB::table('projects')->where('id',$project)->first(),'invoice'=>$record]);
    }

    public function store(Request $request, ProjectSubscription $subscriptions)
    {
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $planId=$request->input('plan_id');
        $trial=(is_int($planId) || (is_string($planId) && ctype_digit($planId))) && DB::table('subscription_plans')->where('id',$planId)->where('duration_months',1)->where('monthly_amount_minor',0)->exists();
        $data = $request->validate([
            'name'=>'required|string|max:160','code'=>'required|alpha_dash:ascii|max:32|unique:projects,code',
            'slug'=>['required','string','max:180','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/','unique:projects,slug','not_in:create'],
            'district'=>'nullable|string|max:100','first_name'=>'required|string|max:80','last_name'=>'required|string|max:80',
            'location'=>'required|string|max:255','share_number'=>'required|numeric|decimal:0,4|min:0.0001|max:9999999999.9999',
            'email'=>['required','email','max:255',Rule::unique('users','email')],
            'password'=>['required','confirmed',Password::min(12)->letters()->numbers()],
            'phone'=>['required','regex:/^\+?[0-9]{10,15}$/'],
            'plan_id'=>['required','integer',Rule::exists('subscription_plans','id')->where('is_active',true)],
            'monthly_amount'=>['nullable',SubscriptionRate::RULE],
            'starts_on'=>'required|date_format:Y-m-d|after_or_equal:2026-01-01',
            'free_demo_until'=>[Rule::requiredIf($trial),'nullable','date_format:Y-m-d','before:starts_on'],
            'first_due_on'=>['nullable','date_format:Y-m-d','after_or_equal:starts_on'],
        ]);
        $data['first_due_on'] ??= $data['starts_on'];
        try {
            $project = $subscriptions->create($data, $request->user());
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'The email, project code or URL slug was just assigned by another request. Review these values and retry.']);
        }
        return redirect()->route('platform.projects.show', $project)->with('status','Project and Project Admin created. Share the initial password securely; it is not stored in readable form.');
    }

    public function show(int $project, ProjectSubscription $subscriptions)
    {
        $record = DB::table('projects')->where('id',$project)->first(); abort_unless($record,404);
        $subscriptions->accrue($project);
        $subscription = DB::table('project_subscriptions as s')->join('users as u','u.id','=','s.admin_user_id')->where('s.project_id',$project)->select('s.*','u.email')->first();
        $dueMinor=$subscription ? DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->whereNull('paid_at')->where('due_on','<=',today('Asia/Dhaka')->toDateString())->sum('amount_minor') : 0;
        return view('projects::subscriptions.show', ['project'=>$record,'subscription'=>$subscription,'dueMinor'=>$dueMinor]);
    }

    public function edit(int $project)
    {
        $record=DB::table('projects')->where('id',$project)->first(); abort_unless($record,404);
        $subscription=DB::table('project_subscriptions as s')->join('users as u','u.id','=','s.admin_user_id')->where('s.project_id',$project)->select('s.*','u.email')->first();
        return view('projects::subscriptions.edit',['project'=>$record,'subscription'=>$subscription]);
    }

    public function changeForm(int $project, ProjectSubscription $billing)
    {
        $billing->accrue($project);
        $record=DB::table('projects')->where('id',$project)->first();abort_unless($record,404);
        $subscription=DB::table('project_subscriptions')->where('project_id',$project)->first();abort_unless($subscription,404);
        $pending=DB::table('project_subscription_terms')->where('subscription_id',$subscription->id)->whereNull('cancelled_at')->whereNotNull('created_by')->where('starts_on','>',today('Asia/Dhaka')->toDateString())->orderByDesc('id')->first();
        return view('projects::subscriptions.change',[
            'project'=>$record,'subscription'=>$subscription,'pending'=>$pending,'effectiveOn'=>$billing->nextChangeDate($subscription),'selectedPlanId'=>$subscription->plan_id,
            'plans'=>DB::table('subscription_plans')->where('is_active',true)->where('monthly_amount_minor','>',0)->orderBy('monthly_amount_minor')->get(),
        ]);
    }

    public function changePlan(int $project, Request $request, ProjectSubscription $billing)
    {
        $data=$request->validate(['version'=>'required|integer|min:1','plan_id'=>'required|integer','timing'=>'required|in:now,next_cycle','reason'=>'required|string|max:500','monthly_amount'=>['nullable',SubscriptionRate::RULE],'effective_on'=>'prohibited']);
        $billing->changePlan($project,$data,$request->user());
        return redirect()->route('platform.projects.show',$project)->with('status','Subscription plan change saved. The effective date and agreed rate are recorded in plan history.');
    }

    public function cancelPlan(int $project, Request $request, ProjectSubscription $billing)
    {
        $data=$request->validate(['version'=>'required|integer|min:1']);
        $billing->cancelPending($project,(int)$data['version'],$request->user());
        return redirect()->route('platform.projects.change',$project)->with('status','Pending plan change cancelled. You can choose another plan.');
    }

    public function access(int $project, Request $request, ProjectSubscription $billing)
    {
        $data=$request->validate(['version'=>'required|integer|min:1','access'=>'required|in:active,suspended','reason'=>'required|string|max:500']);
        $billing->setAccess($project,$data,$request->user());
        return redirect()->route('platform.projects.show',$project)->with('status',$data['access']==='suspended' ? 'Project access suspended. Billing history is retained; scheduled billing continues.' : 'Manual suspension removed. An expired trial still requires a paid plan.');
    }

    public function history(int $project, ProjectSubscription $billing)
    {
        $billing->accrue($project);
        $s=DB::table('project_subscriptions')->where('project_id',$project)->first();abort_unless($s,404);
        return DataTables::of(DB::table('project_subscription_terms as t')->leftJoin('users as u','u.id','=','t.created_by')->where('t.subscription_id',$s->id)->select('t.*','u.name as changed_by'))
            ->editColumn('monthly_amount_minor',fn ($row)=>'BDT '.number_format($row->monthly_amount_minor/100,2))
            ->addColumn('status',function ($row) {
                $today=today('Asia/Dhaka')->toDateString();
                $label=$row->cancelled_at ? 'Cancelled' : ($row->starts_on>$today ? 'Scheduled' : (($row->billing_until && $row->billing_until<=$today) ? 'Previous' : (($row->ends_on && $row->ends_on<=$today) ? 'Expired' : 'Current')));
                return view('components.admin.status-badge',['active'=>$label==='Current','activeLabel'=>$label,'inactiveLabel'=>$label])->render();
            })->rawColumns(['status'])->toJson();
    }

    public function update(int $project, Request $request, ProjectSubscription $subscriptions)
    {
        abort_unless(DB::table('projects')->where('id',$project)->exists(),404);
        $subscription=DB::table('project_subscriptions')->where('project_id',$project)->first();
        if($subscription) $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $rules=[
            'name'=>'required|string|max:160',
            'code'=>['required','alpha_dash:ascii','max:32',Rule::unique('projects','code')->ignore($project)],
            'district'=>'nullable|string|max:100',
            'location'=>'required|string|max:255','share_number'=>'required|numeric|decimal:0,4|min:0.0001|max:9999999999.9999',
            'plan_id'=>'prohibited','monthly_amount'=>'prohibited','starts_on'=>'prohibited','first_due_on'=>'prohibited',
        ];
        if($subscription) $rules += [
            'first_name'=>'required|string|max:80','last_name'=>'required|string|max:80',
            'email'=>['required','email','max:255',Rule::unique('users','email')->ignore($subscription->admin_user_id)],
            'phone'=>['required','regex:/^\+?[0-9]{10,15}$/'],
        ];
        $data=$request->validate($rules);
        try {
            DB::transaction(function () use ($project,$request,$subscriptions,$data) {
                DB::table('projects')->where('id',$project)->lockForUpdate()->first();
                $subscription=DB::table('project_subscriptions')->where('project_id',$project)->lockForUpdate()->first();
                $allocated=DB::table('land_share_allocations as a')->join('property_sales as s','s.id','=','a.sale_id')->where('s.project_id',$project)->sum('a.quantity');
                if(PropertyOwnership::units((string)$allocated)>PropertyOwnership::units((string)$data['share_number'])) throw \Illuminate\Validation\ValidationException::withMessages(['share_number'=>'Share number cannot be less than already allocated shares.']);
                DB::table('projects')->where('id',$project)->update(['name'=>$data['name'],'code'=>$data['code'],'district'=>$data['district'] ?? null,'address'=>$data['location'],'total_land_shares'=>$data['share_number'],'updated_at'=>now()]);
                if($subscription) {
                    DB::table('project_subscriptions')->where('id',$subscription->id)->update(['admin_first_name'=>$data['first_name'],'admin_last_name'=>$data['last_name'],'phone'=>$data['phone'] ?? null,'updated_at'=>now()]);
                    $admin=DB::table('users')->where('id',$subscription->admin_user_id)->lockForUpdate()->first();
                    $changes=['name'=>trim($data['first_name'].' '.$data['last_name']),'email'=>$data['email'],'updated_at'=>now()];
                    if($admin->email!==$data['email']) $changes['email_verified_at']=null;
                    DB::table('users')->where('id',$subscription->admin_user_id)->update($changes);
                }
                $subscriptions->audit($request->user(),$project,'tenant.updated',['fields'=>array_keys($data)]);
            },3);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'The project code or admin email is already in use.']);
        }
        return redirect()->route('platform.projects.show',$project)->with('status','Project details updated successfully.');
    }

    public function passwordForm(int $project)
    {
        $record=DB::table('projects')->where('id',$project)->first();abort_unless($record,404);
        $subscription=DB::table('project_subscriptions')->where('project_id',$project)->first();abort_unless($subscription,404);
        $admin=DB::table('users')->where('id',$subscription->admin_user_id)->first();abort_unless($admin,404);
        return view('projects::subscriptions.password',['project'=>$record,'admin'=>$admin,'version'=>hash('sha256',$admin->password)]);
    }

    public function reminder(int $project, Request $request, \Modules\Projects\Services\SubscriptionReminder $reminder)
    {
        $reminder->send($project,$request->user());
        return redirect()->route('platform.projects.show',$project)->with('status','The SMS gateway accepted the due-payment reminder. Delivery is subject to the provider.');
    }

    public function resetPassword(int $project, Request $request, ProjectSubscription $subscriptions)
    {
        $data=$request->validate(['version'=>'required|string|size:64','password'=>['required','confirmed',Password::min(12)->letters()->numbers()]]);
        DB::transaction(function () use ($project,$request,$subscriptions,$data) {
            $subscription=DB::table('project_subscriptions')->where('project_id',$project)->lockForUpdate()->first();abort_unless($subscription,404);
            $admin=DB::table('users')->where('id',$subscription->admin_user_id)->lockForUpdate()->first();abort_unless($admin,404);
            abort_if($admin->id===$request->user()->id || DB::table('user_global_roles')->where('user_id',$admin->id)->exists(),403);
            if(!hash_equals(hash('sha256',$admin->password),$data['version'])) throw \Illuminate\Validation\ValidationException::withMessages(['version'=>'The password changed in another session. Reload before resetting it.']);
            DB::table('users')->where('id',$admin->id)->update(['password'=>Hash::make($data['password']),'remember_token'=>Str::random(60),'updated_at'=>now()]);
            DB::table('sessions')->where('user_id',$admin->id)->delete();
            DB::table('password_reset_tokens')->where('email',$admin->email)->delete();
            $subscriptions->audit($request->user(),$project,'tenant.admin_password_reset',['admin_user_id'=>$admin->id]);
        },3);
        return redirect()->route('platform.projects.show',$project)->with('status','Project Admin password reset. Existing sessions have been signed out. Share the new password securely.');
    }

    public function paid(int $project, int $invoice, Request $request, ProjectSubscription $subscriptions)
    {
        $data = $request->validate(['payment_reference'=>'required|string|max:120']);
        DB::transaction(function () use ($project,$invoice,$request,$subscriptions,$data) {
            $subscription = DB::table('project_subscriptions')->where('project_id',$project)->first(); abort_unless($subscription,404);
            $record = DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->where('id',$invoice)->lockForUpdate()->first(); abort_unless($record,404);
            if ($record->paid_at) return;
            DB::table('project_subscription_invoices')->where('id',$invoice)->update(['paid_at'=>now(),'paid_by'=>$request->user()->id,'payment_reference'=>$data['payment_reference'],'updated_at'=>now()]);
            $subscriptions->audit($request->user(),$project,'subscription.paid',['invoice_id'=>$invoice,'amount_minor'=>$record->amount_minor,'payment_reference'=>$data['payment_reference']]);
        },3);
        return redirect()->route('platform.projects.show',$project)->with('status','Subscription payment recorded.');
    }
}
