<?php

namespace Modules\Dashboard\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Dashboard\Services\ProjectContext;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Finance\Services\ProjectCashLedger;
use Yajra\DataTables\Facades\DataTables;

class ProjectOverviewController
{
    private function project(Request $request,string $permission): object
    {
        $context=app(ProjectContext::class);$project=$context->current($request->user());abort_unless($project,403);
        abort_unless($context->allows($request->user(),$project->id,$permission),403);
        if($request->filled('project_id'))abort_unless((string)$request->project_id===(string)$project->id,403);
        return $project;
    }

    public function data(Request $request,ProjectCashLedger $ledger)
    {
        $p=$this->project($request,'finance.view');
        $request->validate(['category'=>['nullable',Rule::in(array_keys(ProjectCashLedger::HEADS))]]);
        $query=$ledger->rows($p->id);
        if($request->filled('category'))$query->where('category',$request->category);
        return DataTables::query($query)
            ->editColumn('type',fn($r)=>view('components.admin.status-badge',['active'=>$r->type==='income','activeLabel'=>'জমা','inactiveLabel'=>'খরচ'])->render())
            ->editColumn('category',fn($r)=>ProjectCashLedger::HEADS[$r->category] ?? $r->category)
            ->editColumn('amount_minor',fn($r)=>($r->type==='income' ? '+ ' : '− ').$ledger->money((int)$r->amount_minor))
            ->rawColumns(['type'])->toJson();
    }

    public function store(Request $request,ProjectCashLedger $ledger)
    {
        $p=$this->project($request,'finance.manage');
        $data=$request->validate([
            'request_key'=>'required|uuid','type'=>'required|in:income,expense',
            'category'=>['required',Rule::in($request->type==='income' ? ProjectCashLedger::INCOME_HEADS : ProjectCashLedger::EXPENSE_HEADS)],
            'entry_on'=>'required|date_format:Y-m-d|before_or_equal:'.today('Asia/Dhaka')->toDateString(),
            'amount'=>['required','regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/','numeric','min:0.01','max:9999999999.99'],
            'party'=>'required|string|max:160','description'=>'required|string|max:500',
            'reference'=>['required','string','max:80'],
        ]);
        try{$id=$ledger->post($p->id,$data,$request->user()->id);}
        catch(\Illuminate\Database\UniqueConstraintViolationException){throw \Illuminate\Validation\ValidationException::withMessages(['reference'=>'This project already has a transaction with that reference.']);}
        return response()->json(['message'=>'Transaction recorded.','id'=>$id]);
    }

    public function settings(Request $request)
    {
        $p=$this->project($request,'finance.manage');
        $data=$request->validate(['version'=>'required|string|size:64','budget'=>['nullable','regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/','numeric','min:0.01'],'site_store_location'=>'nullable|string|max:180']);
        DB::transaction(function () use ($p,$data,$request) {
            $project=DB::table('projects')->where('id',$p->id)->lockForUpdate()->first();
            abort_unless(hash_equals(self::version($project),$data['version']),409,'These settings changed. Reload before saving.');
            $changes=['budget_minor'=>isset($data['budget']) ? app(InstallmentSchedule::class)->cents($data['budget']) : null,'site_store_location'=>$data['site_store_location'] ?? null,'updated_at'=>now()];
            DB::table('projects')->where('id',$p->id)->update($changes);
            DB::table('access_activity_logs')->insert(['actor_user_id'=>$request->user()->id,'action'=>'project.overview_settings_updated','subject_type'=>'project','subject_id'=>$p->id,'details'=>json_encode($changes),'created_at'=>now()]);
        },3);
        return response()->json(['message'=>'Dashboard settings saved.']);
    }

    public static function version(object $project): string
    {
        return hash('sha256',json_encode([$project->budget_minor,$project->site_store_location]));
    }
}
