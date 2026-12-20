<?php

namespace Modules\AccessControl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Services\ProjectTeam;
use Yajra\DataTables\Facades\DataTables;

class ProjectTeamController
{
    public function __construct(private ProjectTeam $team) {}

    public function index(string $kind,Request $request)
    {
        $project=$this->team->project($request->user());
        return view('accesscontrol::admin.team.index',[
            'kind'=>$kind,'project'=>DB::table('projects')->where('id',$project)->first(),
            'roles'=>$this->team->roleChoices($request->user(),$project),
            'permissions'=>DB::table('permissions')->whereIn('id',$this->team->permissions($request->user(),$project))->whereNotIn('code',['admin.access','projects.view'])->orderBy('code')->get()->groupBy(fn ($p)=>explode('.',$p->code)[0]),
        ]);
    }

    public function data(string $kind,Request $request)
    {
        $project=$this->team->project($request->user());
        if($kind==='roles') {
            $counts=DB::table('user_project_roles')->where('project_id',$project)->groupBy('role_id')->select('role_id')->selectRaw('COUNT(DISTINCT user_id) as assigned_users');
            $query=DB::table('roles as r')->leftJoinSub($counts,'assigned',fn ($j)=>$j->on('assigned.role_id','=','r.id'))->where('r.project_id',$project)->select('r.*')->selectRaw('COALESCE(assigned.assigned_users,0) as assigned_users');
            return DataTables::of($query)->addColumn('role_type',fn ($r)=>view('components.admin.status-badge',['active'=>(bool)$r->is_protected,'activeLabel'=>'Protected','inactiveLabel'=>'Custom'])->render())
                ->addColumn('actions',fn ($r)=>$this->team->canEditRole($r,$request->user(),$project) ? view('components.action-btn',['editUrl'=>route('admin.team.edit',[$kind,$r->id]),'editDialog'=>'team-drawer','editLabel'=>'Edit project role'])->render() : '')
                ->rawColumns(['role_type','actions'])->toJson();
        }
        $names=DB::table('user_project_roles as a')->join('roles as r','r.id','=','a.role_id')->where('a.project_id',$project)->groupBy('a.user_id')->select('a.user_id')->selectRaw('GROUP_CONCAT(r.name) as role_names');
        $query=DB::table('users as u')->joinSub($names,'assigned',fn ($j)=>$j->on('assigned.user_id','=','u.id'))
            ->whereNotExists(fn ($q)=>$q->selectRaw('1')->from('user_global_roles as g')->whereColumn('g.user_id','u.id'))->select('u.id','u.name','u.email','u.account_active','u.created_at','assigned.role_names');
        return DataTables::of($query)->editColumn('account_active',fn ($r)=>view('components.admin.status-badge',['active'=>(bool)$r->account_active])->render())
            ->addColumn('actions',fn ($r)=>$this->team->canEditUser($r->id,$request->user(),$project) ? view('components.action-btn',['editUrl'=>route('admin.team.edit',[$kind,$r->id]),'editDialog'=>'team-drawer','editLabel'=>'Edit project user'])->render() : '')
            ->rawColumns(['account_active','actions'])->toJson();
    }

    public function edit(string $kind,int $record,Request $request)
    {
        $project=$this->team->project($request->user());
        if($kind==='roles') {
            $role=DB::table('roles')->where('project_id',$project)->where('id',$record)->first();abort_unless($role,404);
            abort_unless($this->team->canEditRole($role,$request->user(),$project),403);
            $data=['name'=>$role->name,'permissions'=>DB::table('role_permissions')->where('role_id',$role->id)->pluck('permission_id')->map(fn ($id)=>(int)$id)->all()];
            $version=$this->team->roleVersion($role);
        } else {
            $user=DB::table('users')->where('id',$record)->whereExists(fn ($q)=>$q->selectRaw('1')->from('user_project_roles as a')->whereColumn('a.user_id','users.id')->where('a.project_id',$project))->first();abort_unless($user,404);
            abort_unless($this->team->canEditUser($record,$request->user(),$project),403);
            $data=['name'=>$user->name,'email'=>$user->email,'account_active'=>(bool)$user->account_active,'roles'=>DB::table('user_project_roles')->where('user_id',$record)->where('project_id',$project)->pluck('role_id')->map(fn ($id)=>(int)$id)->all()];
            $version=$this->team->userVersion($user,$project);
        }
        return response()->json(['data'=>$data,'version'=>$version,'update_url'=>route('admin.team.update',[$kind,$record])]);
    }

    public function save(string $kind,Request $request,?int $record=null)
    {
        $project=$this->team->project($request->user());
        // Check ownership before validating submitted identifiers or account details.
        if($record) {
            if($kind==='roles')abort_unless(DB::table('roles')->where('id',$record)->where('project_id',$project)->exists(),404);
            else abort_unless(DB::table('user_project_roles')->where('user_id',$record)->where('project_id',$project)->exists(),404);
        }
        $common=['name'=>'required|string|max:100','version'=>[$record ? 'required' : 'prohibited','string','size:64'],'scope'=>'prohibited','global_roles'=>'prohibited','code'=>'prohibited'];
        if($kind==='roles')$rules=$common+['permissions'=>'nullable|array|max:100','permissions.*'=>['integer','distinct',Rule::exists('permissions','id')]];
        else {
            $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
            $rules=$common+['email'=>['required','email','max:255',Rule::unique('users','email')->ignore($record)],'password'=>[$record ? 'nullable' : 'required','confirmed',Password::min(12)->letters()->numbers()],'account_active'=>'required|boolean','roles'=>'required|array|min:1|max:10','roles.*'=>'integer|distinct'];
        }
        $data=$request->validate($rules);
        try {$id=$kind==='roles' ? $this->team->saveRole($project,$data,$request->user(),$record) : $this->team->saveUser($project,$data,$request->user(),$record);}
        catch(\Illuminate\Database\UniqueConstraintViolationException){throw ValidationException::withMessages([$kind==='users' ? 'email' : 'name'=>'This value was just assigned. Review it and try again.']);}
        return response()->json(['id'=>$id,'message'=>$kind==='roles' ? 'Project role saved.' : 'Project user saved.']);
    }
}
