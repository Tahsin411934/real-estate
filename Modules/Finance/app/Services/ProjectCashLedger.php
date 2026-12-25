<?php

namespace Modules\Finance\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ProjectCashLedger
{
    public const HEADS = [
        'member_payments'=>'শেয়ার / কিস্তির জমা', 'capital'=>'মূলধন / পার্টনার জমা', 'other_income'=>'অন্যান্য আয়',
        'steel'=>'রড / স্টিল', 'cement'=>'সিমেন্ট', 'sand_bricks'=>'বালু / ইট / খোয়া',
        'labour'=>'শ্রমিক / ঠিকাদার', 'finishing'=>'ফিনিশিং / ইলেকট্রিক্যাল',
        'land_approvals'=>'জমি / অনুমোদন', 'other_expense'=>'অন্যান্য খরচ',
    ];
    public const INCOME_HEADS=['capital','other_income'];
    public const EXPENSE_HEADS=['steel','cement','sand_bricks','labour','finishing','land_approvals','other_expense'];

    public function rows(int $project): Builder
    {
        $entries=DB::table('project_cash_entries')->where('project_id',$project)->where('entry_on','<=',today('Asia/Dhaka')->toDateString())
            ->select('id','entry_on','type','category','party','description','reference','amount_minor');
        $payments=DB::table('sale_payments as p')->join('property_sales as s','s.id','=','p.sale_id')
            ->join('member_profiles as m','m.id','=','s.customer_profile_id')
            ->where('s.project_id',$project)->where('p.received_on','<=',today('Asia/Dhaka')->toDateString())
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('sale_payment_reversals as r')->whereColumn('r.payment_id','p.id'))
            ->select('p.id','p.received_on as entry_on')->selectRaw("'income' as type, 'member_payments' as category")
            ->addSelect('m.full_name as party')->selectRaw("'Member installment / property payment' as description")
            ->addSelect('p.payment_number as reference')->selectRaw('CAST(ROUND(p.amount * 100) AS SIGNED) as amount_minor');
        return DB::query()->fromSub($entries->unionAll($payments),'cash');
    }

    public function post(int $project,array $data,int $actor): int
    {
        return DB::transaction(function () use ($project,$data,$actor) {
            DB::table('projects')->where('id',$project)->lockForUpdate()->firstOrFail();
            $fields=collect($data)->only(['request_key','type','category','entry_on','party','description','reference'])->all();
            $fields['amount_minor']=app(InstallmentSchedule::class)->cents($data['amount']);
            $existing=DB::table('project_cash_entries')->where('request_key',$data['request_key'])->first();
            if($existing) {
                abort_unless((int)$existing->project_id===$project,409,'This submission key was already used.');
                foreach($fields as $key=>$value)abort_unless((string)$existing->$key===(string)$value,409,'This transaction was already recorded with different details.');
                return $existing->id;
            }
            $id=DB::table('project_cash_entries')->insertGetId($fields+['project_id'=>$project,'recorded_by_user_id'=>$actor,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('access_activity_logs')->insert(['actor_user_id'=>$actor,'action'=>'project.cash_posted','subject_type'=>'project','subject_id'=>$project,'details'=>json_encode(['entry_id'=>$id,'type'=>$data['type'],'amount_minor'=>$fields['amount_minor']]),'created_at'=>now()]);
            return $id;
        },3);
    }

    public static function money(int $minor): string
    {
        $digits=(string)intdiv(abs($minor),100);
        if(strlen($digits)>3) $digits=preg_replace('/\B(?=(\d{2})+(?!\d))/',',',substr($digits,0,-3)).','.substr($digits,-3);
        $fraction=abs($minor)%100;
        return ($minor<0 ? '−' : '').'৳ '.$digits.($fraction ? '.'.str_pad((string)$fraction,2,'0',STR_PAD_LEFT) : '');
    }
}
