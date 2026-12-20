<?php

namespace Modules\Projects\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\Projects\Services\ProjectSubscription;

class SubscriptionExamplesSeeder extends Seeder
{
    public const PLANS = [
        'BuildSelf Free — 1 Month' => [0, ['One month to explore the workspace', 'Member directory', 'Property inventory', 'No automatic charges'], 1],
        'BuildSelf Starter' => [100000, ['Project workspace', 'Member directory', 'Property inventory', 'Flat booking records']],
        'BuildSelf Essentials' => [200000, ['Shareholder portal', 'Installment schedules', 'Payment receipts', 'Member ledger', 'Property inventory']],
        'BuildSelf Growth' => [350000, ['Shareholder portal', 'Property inventory', 'Bookings & agreements', 'Installment tracking', 'Payments & receipts', 'Member ledger']],
        'BuildSelf Professional' => [500000, ['Shareholder portal', 'Property inventory', 'Bookings & agreements', 'Payments & receipts', 'Member ledger', 'Materials & requisitions', 'Construction updates']],
        'BuildSelf Enterprise' => [800000, ['Shareholder portal', 'Land shares & unit allotments', 'Bookings & agreements', 'Payments & receipt exports', 'Payment reversal records', 'Materials & requisitions', 'Construction milestones', 'Site photo updates']],
    ];

    public function run(User $actor, array $passwords): array
    {
        return DB::transaction(function () use ($actor, $passwords) {
            $plans=[];
            foreach(self::PLANS as $name=>$definition) {
                [$amount,$features]=$definition;$duration=$definition[2] ?? null;
                $plan=DB::table('subscription_plans')->where('name',$name)->first();
                if(!$plan) {
                    $id=DB::table('subscription_plans')->insertGetId(['name'=>$name,'monthly_amount_minor'=>$amount,'features'=>json_encode($features,JSON_THROW_ON_ERROR),'duration_months'=>$duration,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
                    DB::table('access_activity_logs')->insert(['actor_user_id'=>$actor->id,'action'=>'subscription.plan.created','subject_type'=>'subscription_plan','subject_id'=>$id,'details'=>json_encode(['source'=>'requested_subscription_examples']),'created_at'=>now()]);
                } else { $id=$plan->id; }
                $plans[$name]=$id;
            }
            $examples=[
                ['code'=>'DEMO-BSH','slug'=>'demo-buildself-heights','name'=>'BuildSelf Heights (Demo)','first_name'=>'Heights','last_name'=>'Demo Admin','email'=>'heights.demo@example.test','plan'=>'BuildSelf Growth'],
                ['code'=>'DEMO-GVR','slug'=>'demo-garden-view-residence','name'=>'Garden View Residence (Demo)','first_name'=>'Garden View','last_name'=>'Demo Admin','email'=>'gardenview.demo@example.test','plan'=>'BuildSelf Professional'],
            ];
            $result=[];$service=app(ProjectSubscription::class);
            foreach($examples as $example) {
                $existing=DB::table('projects')->where('code',$example['code'])->first();
                if($existing) {
                    $subscription=DB::table('project_subscriptions as s')->join('users as u','u.id','=','s.admin_user_id')->where('s.project_id',$existing->id)->where('u.email',$example['email'])->first();
                    if($existing->slug!==$example['slug'] || !$subscription) throw new \RuntimeException('A demo project code is already used by unrelated data.');
                    $result[]=['id'=>$existing->id,'name'=>$existing->name,'email'=>$example['email'],'created'=>false];
                    continue;
                }
                if(empty($passwords[$example['email']])) throw new \RuntimeException('A unique initial password is required for each demo project administrator.');
                $id=$service->create($example+['plan_id'=>$plans[$example['plan']],'district'=>'Chattogram','password'=>$passwords[$example['email']],'starts_on'=>today('Asia/Dhaka')->toDateString(),'first_due_on'=>today('Asia/Dhaka')->addDays(7)->toDateString()],$actor);
                DB::table('projects')->where('id',$id)->update(['status'=>'active','description'=>'Demonstration project for the BuildSelf subscription and Project Admin workflow.']);
                $service->accrue($id);
                $result[]=['id'=>$id,'name'=>$example['name'],'email'=>$example['email'],'created'=>true];
            }
            return $result;
        },3);
    }
}
