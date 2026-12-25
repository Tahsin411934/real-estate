<?php

namespace Modules\Dashboard\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Finance\Services\ProjectCashLedger;

class ProjectOverview
{
    public function finance(int $project): array
    {
        $ledger=app(ProjectCashLedger::class);
        $totals=$ledger->rows($project)->selectRaw("COALESCE(SUM(CASE WHEN type='income' THEN amount_minor ELSE 0 END),0) as income, COALESCE(SUM(CASE WHEN type='expense' THEN amount_minor ELSE 0 END),0) as expense")->first();
        $heads=$ledger->rows($project)->where('type','expense')->groupBy('category')->select('category')->selectRaw('SUM(amount_minor) as amount')->get();
        $months=[];$start=CarbonImmutable::today('Asia/Dhaka')->startOfMonth()->subMonths(5);
        $monthly=$ledger->rows($project)->where('entry_on','>=',$start->toDateString())
            ->selectRaw("SUBSTR(entry_on,1,7) as month, SUM(CASE WHEN type='income' THEN amount_minor ELSE 0 END) as income, SUM(CASE WHEN type='expense' THEN amount_minor ELSE 0 END) as expense")
            ->groupByRaw('SUBSTR(entry_on,1,7)')->get()->keyBy('month');
        for($i=0;$i<6;$i++) {
            $month=$start->addMonths($i);
            $values=$monthly->get($month->format('Y-m'));
            $months[]=['label'=>['জানু','ফেব্রু','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টে','অক্টো','নভে','ডিসে'][$month->month-1].' '.$month->format('y'),'income'=>(int)($values->income ?? 0),'expense'=>(int)($values->expense ?? 0)];
        }
        return ['income'=>(int)$totals->income,'expense'=>(int)$totals->expense,'balance'=>(int)$totals->income-(int)$totals->expense,'heads'=>$heads,'months'=>$months];
    }

    public function stock(int $project): array
    {
        $stock=DB::table('materials as m')->leftJoin('project_material_stocks as s',fn($j)=>$j->on('s.material_id','=','m.id')->on('s.project_id','=','m.project_id'))->where('m.project_id',$project);
        $value=(clone $stock)->selectRaw('COALESCE(SUM(ROUND(COALESCE(s.on_hand_qty,0) * COALESCE(m.valuation_rate_minor,0))),0) as value')->first()->value;
        return ['value'=>(int)$value,
            'unpriced'=>(clone $stock)->where('s.on_hand_qty','>',0)->whereNull('m.valuation_rate_minor')->count(),
            'alerts'=>(clone $stock)->where('m.is_active',true)->whereNotNull('m.reorder_level')->whereRaw('COALESCE(s.on_hand_qty,0) <= m.reorder_level')->count(),
            'configured'=>(clone $stock)->whereNotNull('m.reorder_level')->count(),
            'items'=>(clone $stock)->count(),
            'movements'=>DB::table('material_stock_movements')->where('project_id',$project)->where('recorded_at','<=',now())->count()];
    }
}
