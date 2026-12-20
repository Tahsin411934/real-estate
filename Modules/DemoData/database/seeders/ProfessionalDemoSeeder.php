<?php

namespace Modules\DemoData\Database\Seeders;

use Modules\AccessControl\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Modules\AccessControl\Services\AccessManagement;
use Modules\Projects\Services\PropertyPricing;
use Modules\Sales\Services\PropertyBooking;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Finance\Services\PaymentLedger;

class ProfessionalDemoSeeder extends \Illuminate\Database\Seeder
{
    public const TABLES = [
        'project_subscription_invoices','project_subscription_terms','project_subscriptions','subscription_plans',
        'construction_activity','construction_images','construction_updates','construction_milestones',
        'material_stock_movements','material_requisition_items','material_requisitions','project_material_stocks','materials',
        'sale_payment_allocations','money_receipts','sale_payment_reversals','sale_payments','sale_installments',
        'land_share_allocations','unit_allotments','property_sales','property_bookings','property_status_histories',
        'properties','building_floors','buildings','member_applications','member_profiles','access_activity_logs','activity_logs',
        'user_project_roles','user_global_roles','role_permissions','roles','permissions','sessions','password_reset_tokens',
        'users','jobs','job_batches','failed_jobs','cache_locks','cache','contact_messages',
    ];

    public function run(string $password): array
    {
        return DB::transaction(function () use ($password) {
            $projects = DB::table('projects')->orderBy('id')->get();
            if ($projects->isEmpty()) throw new RuntimeException('Projects must exist before demo reset.');
            $projectSnapshot = json_encode($projects);
            $imageSnapshot = json_encode(DB::table('project_images')->orderBy('id')->get());
            $permissions = DB::table('permissions')->get(['code','name'])->map(fn ($r) => (array) $r)->all();
            foreach (self::TABLES as $table) if (Schema::hasTable($table)) DB::table($table)->delete();
            DB::table('permissions')->insert($permissions);
            $all = DB::table('permissions')->pluck('code')->all();
            $adminRole = $this->role('administrator','Administrator','global',$all);
            $accountsRole = $this->role('accounts_officer','Accounts Officer','global',['admin.access','projects.view','members.view','payments.view','payments.manage','payments.reverse','installments.view','installments.manage','ledger.view','ledger.export','sales.view']);
            $managerRole = $this->role('project_manager','Project Manager','project',array_values(array_diff(AccessManagement::PROJECT_PERMISSIONS,['payments.reverse'])));
            $salesRole = $this->role('sales_officer','Sales Officer','project',['admin.access','projects.view','inventory.view','bookings.view','bookings.manage','sales.view']);
            $this->role('project_viewer','Project Viewer','project',['admin.access','projects.view','inventory.view','bookings.view','sales.view']);
            $admin = $this->user('Super Admin','superadmin@gmail.com',$password);
            $accountant = $this->user('Demo Accounts Officer','accounts.demo@example.test',Str::password(24));
            $manager = $this->user('Demo Project Manager','manager.demo@example.test',Str::password(24));
            $salesUser = $this->user('Demo Sales Officer','sales.demo@example.test',Str::password(24));
            foreach ([[$admin,$adminRole],[$accountant,$accountsRole]] as [$user,$role]) DB::table('user_global_roles')->insert(['user_id'=>$user,'role_id'=>$role,'role_scope'=>'global','assigned_at'=>now()]);
            $booking = app(PropertyBooking::class); $money = app(InstallmentSchedule::class); $ledger = app(PaymentLedger::class);
            $levels = ['demo-urban-oasis'=>8,'demo-shobuj-terraces'=>4,'demo-lake'=>5,'demo-green'=>4,'demo-garden'=>4,'demo-river'=>5,'demo-city'=>6];
            foreach ($projects as $index => $project) {
                foreach ([[$manager,$managerRole],[$salesUser,$salesRole]] as [$user,$role]) {
                    if ($index < 2) DB::table('user_project_roles')->insert(['user_id'=>$user,'project_id'=>$project->id,'role_id'=>$role,'role_scope'=>'project','assigned_at'=>now()]);
                }
                $floors = $levels[$project->slug] ?? 4;
                $rate = 6500 + $index * 350; // Illustrative demo rates, not market quotations.
                $building = DB::table('buildings')->insertGetId(['project_id'=>$project->id,'code'=>'BLD-A','name'=>$project->name.' — Tower A','created_at'=>now(),'updated_at'=>now()]);
                $units = [];
                for ($level=0;$level<=$floors;$level++) {
                    $floor = DB::table('building_floors')->insertGetId(['project_id'=>$project->id,'building_id'=>$building,'level'=>$level,'label'=>$level ? 'Level '.str_pad((string)$level,2,'0',STR_PAD_LEFT) : 'Ground — Arrival & Parking','created_at'=>now(),'updated_at'=>now()]);
                    if (!$level) continue;
                    foreach (['A'=>1250,'B'=>1550,'C'=>1850] as $suffix=>$area) {
                        $units[] = $this->property(['project_id'=>$project->id,'building_floor_id'=>$floor,'code'=>sprintf('A-%02d%s',$level,$suffix),'type'=>'flat','area_sqft'=>$area,'bedrooms'=>$area===1250?2:($area===1550?3:4),'bathrooms'=>$area===1850?3:2,'price_per_sqft'=>$rate+($level-1)*50,'asking_price'=>PropertyPricing::total((string)$area,(string)($rate+($level-1)*50))],$admin);
                    }
                }
                $this->property(['project_id'=>$project->id,'code'=>'LAND-01','type'=>'land','area_sqft'=>7200+$index*400,'asking_price'=>null],$admin);
                for ($n=0;$n<4;$n++) {
                    $number=$index*4+$n+1;
                    $names=['Arif Rahman','Nusrat Jahan','Tanvir Ahmed','Sadia Islam'];
                    $name=$names[$n].' (Demo '.str_pad((string)$number,2,'0',STR_PAD_LEFT).')';
                    $email='member.demo'.$number.'@example.test';
                    $memberUser=$this->user($name,$email,Str::password(24),'invited');
                    $member=DB::table('member_profiles')->insertGetId(['user_id'=>$memberUser,'member_code'=>'MB-'.str_pad((string)$number,4,'0',STR_PAD_LEFT),'full_name'=>$name,'contact_email'=>$email,'phone'=>'010000'.str_pad((string)$number,5,'0',STR_PAD_LEFT),'address'=>'Demonstration member address, '.($project->district ?: 'Bangladesh'),'status'=>'active','created_at'=>now(),'updated_at'=>now()]);
                    $property=DB::table('properties')->where('id',$units[$n])->first();
                    $date=now('Asia/Dhaka')->subDays(90-$n*10)->toDateString();
                    $id=$booking->confirm(['project_id'=>$project->id,'property_id'=>$property->id,'member_id'=>$member,'agreed_price'=>$property->asking_price,'booking_date'=>$date],$admin);
                    if ($n===3) { $booking->cancel($id,$project->id,'Demo cancellation — customer changed requirements',$admin); continue; }
                    if ($n===2) continue;
                    $record=DB::table('property_bookings')->where('id',$id)->first(); $property=DB::table('properties')->where('id',$property->id)->first();
                    $saleId=$booking->convertToSale($id,$project->id,['version'=>$booking->agreementVersion($record,$property),'sale_price'=>$property->asking_price,'agreement_date'=>$date],$admin);
                    $sale=DB::table('property_sales')->where('id',$saleId)->first();
                    $down=$money->decimal(intdiv($money->cents((string)$sale->sale_price),5));
                    $rows=$money->generate($sale,['down_payment'=>$down,'down_payment_date'=>$date,'first_due_date'=>\Carbon\CarbonImmutable::parse($date)->addMonthNoOverflow()->toDateString(),'count'=>12,'interval_months'=>1]);
                    $money->save($saleId,['version'=>$money->version($sale,$money->rows($saleId)),'installments'=>$rows],$admin);
                    $payment=$ledger->post($saleId,['request_key'=>(string)Str::uuid(),'amount'=>$down,'method'=>'bank_transfer','external_reference'=>'DEMO-DP-'.$number,'received_on'=>$date],$accountant);
                    if ($n===0) {
                        $ledger->post($saleId,['request_key'=>(string)Str::uuid(),'amount'=>$rows[1]['amount'],'method'=>'mobile_banking','external_reference'=>'DEMO-INST-'.$number,'received_on'=>$rows[1]['due_date']],$accountant);
                    } elseif ($index===0) {
                        $ledger->reverse($payment,'Demo correction — payment method reference corrected',$accountant);
                        $ledger->post($saleId,['request_key'=>(string)Str::uuid(),'amount'=>$down,'method'=>'bank_transfer','external_reference'=>'DEMO-CORRECTED-'.$number,'received_on'=>$date],$accountant);
                    }
                }
                DB::table('contact_messages')->insert(['name'=>'Demo Buyer '.($index+1),'phone'=>'010000'.str_pad((string)($index+1),5,'0',STR_PAD_LEFT),'email'=>'enquiry.demo'.($index+1).'@example.test','message'=>'Demo enquiry for '.$project->name.'. Please explain the unit sizes, rate per sq ft and payment options.','created_at'=>now()->subHours($index*3),'updated_at'=>now()]);
            }
            if ($projectSnapshot!==json_encode(DB::table('projects')->orderBy('id')->get()) || $imageSnapshot!==json_encode(DB::table('project_images')->orderBy('id')->get())) throw new RuntimeException('Project preservation check failed.');
            DB::table('access_activity_logs')->insert(['actor_user_id'=>$admin,'action'=>'demo.dataset.rebuilt','subject_type'=>'user','subject_id'=>$admin,'details'=>json_encode(['projects_preserved'=>$projects->count(),'demo_only'=>true]),'created_at'=>now()]);
            return ['admin_id'=>$admin,'projects'=>$projects->count(),'buildings'=>DB::table('buildings')->count(),'flats'=>DB::table('properties')->where('type','flat')->count(),'members'=>DB::table('member_profiles')->count(),'bookings'=>DB::table('property_bookings')->count(),'agreements'=>DB::table('property_sales')->count(),'payments'=>DB::table('sale_payments')->count()];
        });
    }

    private function role(string $code,string $name,string $scope,array $permissions): int
    {
        $id=DB::table('roles')->insertGetId(compact('code','name','scope'));
        foreach (DB::table('permissions')->whereIn('code',$permissions)->pluck('id') as $permission) DB::table('role_permissions')->insert(['role_id'=>$id,'permission_id'=>$permission]);
        return $id;
    }
    private function user(string $name,string $email,string $password,?string $memberStatus=null): int
    {
        return User::forceCreate(['name'=>$name,'email'=>$email,'password'=>$password,'email_verified_at'=>now(),'account_active'=>true,'member_portal_status'=>$memberStatus])->id;
    }
    private function property(array $data,int $actor): int
    {
        $id=DB::table('properties')->insertGetId($data+['status'=>'available','status_changed_by_user_id'=>$actor,'status_change_reason'=>'Professional demo inventory','created_at'=>now(),'updated_at'=>now()]);
        if (!DB::table('property_status_histories')->where('property_id',$id)->exists()) DB::table('property_status_histories')->insert(['property_id'=>$id,'from_status'=>null,'to_status'=>'available','changed_by_user_id'=>$actor,'reason'=>'Professional demo inventory','changed_at'=>now()]);
        return $id;
    }
}
