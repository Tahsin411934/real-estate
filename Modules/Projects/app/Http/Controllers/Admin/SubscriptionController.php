<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Projects\Services\ProjectSubscription;

class SubscriptionController
{
    public function index(ProjectSubscription $subscriptions)
    {
        $projects=DB::table('projects as p')->leftJoin('project_subscriptions as s','s.project_id','=','p.id')->leftJoin('users as u','u.id','=','s.admin_user_id')->select('p.id','p.name','p.code','p.status','p.district','s.monthly_amount_minor','s.starts_on','u.email')->orderByDesc('p.id')->paginate(20);
        foreach($projects as $project) {
            if($project->starts_on) $subscriptions->accrue($project->id);
            $project->due_minor=DB::table('project_subscription_invoices as i')->join('project_subscriptions as s','s.id','=','i.subscription_id')->where('s.project_id',$project->id)->whereNull('i.paid_at')->where('i.due_on','<=',today('Asia/Dhaka')->toDateString())->sum('i.amount_minor');
        }
        return view('projects::subscriptions.index',compact('projects'));
    }

    public function store(Request $request, ProjectSubscription $subscriptions)
    {
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $data = $request->validate([
            'name'=>'required|string|max:160','code'=>'required|alpha_dash:ascii|max:32|unique:projects,code',
            'slug'=>['required','string','max:180','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/','unique:projects,slug','not_in:create'],
            'district'=>'nullable|string|max:100','first_name'=>'required|string|max:80','last_name'=>'required|string|max:80',
            'email'=>['required','email','max:255',Rule::unique('users','email')],
            'password'=>['required','confirmed',Password::min(12)->letters()->numbers()],
            'phone'=>['nullable','regex:/^\+?[0-9]{10,15}$/'],
            'monthly_amount'=>['required','regex:/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/'],
            'starts_on'=>'required|date_format:Y-m-d|after_or_equal:2026-01-01',
            'first_due_on'=>'required|date_format:Y-m-d|after_or_equal:starts_on',
        ]);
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
        return view('projects::subscriptions.show', ['project'=>$record,'subscription'=>$subscription,'dueMinor'=>$dueMinor,'invoices'=>$subscription ? DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->orderByDesc('period_on')->paginate(24) : null]);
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
        return back()->with('status','Subscription payment recorded.');
    }
}
