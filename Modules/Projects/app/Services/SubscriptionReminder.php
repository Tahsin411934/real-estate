<?php

namespace Modules\Projects\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;

class SubscriptionReminder
{
    public function configured(): bool
    {
        return filled(config('projects.subscription_sms.endpoint')) && filled(config('projects.subscription_sms.token')) && filled(config('projects.subscription_sms.sender'));
    }

    public function send(int $project, User $actor): void
    {
        if (!$this->configured()) throw ValidationException::withMessages(['sms'=>'SMS provider is not configured. No message has been sent.']);
        $billing=app(ProjectSubscription::class);
        $billing->accrue($project);
        $subscription=DB::table('project_subscriptions as s')->join('projects as p','p.id','=','s.project_id')->where('s.project_id',$project)->select('s.*','p.name as project_name')->first();
        abort_unless($subscription,404);
        if (!preg_match('/^\+?[0-9]{10,15}$/',$subscription->phone ?? '')) throw ValidationException::withMessages(['sms'=>'Add a valid mobile number to this project before sending a reminder.']);
        $due=(int)DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->whereNull('paid_at')->where('due_on','<=',today('Asia/Dhaka')->toDateString())->sum('amount_minor');
        if ($due<=0) throw ValidationException::withMessages(['sms'=>'This project has no subscription payment due.']);
        $key='subscription-reminder:'.$project;
        if (!RateLimiter::attempt($key,1,fn()=>true,60)) throw ValidationException::withMessages(['sms'=>'A reminder was recently requested. Please wait one minute before retrying.']);
        try {
            // Configure an SMS gateway/adapter accepting this JSON contract. A 2xx response means accepted, not delivered.
            $response=Http::withToken(config('projects.subscription_sms.token'))->acceptJson()->timeout(15)->post(config('projects.subscription_sms.endpoint'),[
                'recipient'=>$subscription->phone,'sender'=>config('projects.subscription_sms.sender'),
                'message'=>'BuildSelf: '.$subscription->project_name.' subscription payment due: BDT '.number_format($due/100,2).'. Please contact the platform administrator to arrange payment.',
            ]);
            if (!$response->successful()) throw new \RuntimeException('SMS gateway rejected the request.');
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['sms'=>'The SMS gateway did not confirm acceptance. Check its message history before retrying.']);
        }
        $billing->audit($actor,$project,'subscription.reminder_accepted',['amount_minor'=>$due]);
    }
}
