<?php

namespace Modules\AccessControl\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;

class ProjectTeam
{
    private array $allowed=[];

    public function project(User $actor): int
    {
        $project=request()->attributes->get('buildself.project_id');
        abort_unless($project,403,'Select a project workspace to manage its team.');
        $ids=app(AdminAccess::class)->projectIds($actor,'team.manage');
        abort_unless($ids===null || in_array((int)$project,$ids,true),403);
        return (int)$project;
    }

    public function permissions(User $actor,int $project): array
    {
        $key=$actor->id.'|'.$project;
        if(isset($this->allowed[$key]))return $this->allowed[$key];
        $all=DB::table('permissions')->whereIn('code',AccessManagement::PROJECT_PERMISSIONS)->pluck('id')->map(fn ($id)=>(int)$id)->all();
        if(app(AdminAccess::class)->hasGlobal($actor,'access.manage'))return $this->allowed[$key]=$all;
        $query=fn ($table)=>DB::table($table.' as a')->join('role_permissions as g','g.role_id','=','a.role_id')->where('a.user_id',$actor->id);
        $granted=$query('user_project_roles')->where('a.project_id',$project)->select('g.permission_id')->union($query('user_global_roles')->select('g.permission_id'))->pluck('permission_id')->map(fn ($id)=>(int)$id)->all();
        return $this->allowed[$key]=array_values(array_intersect($all,$granted));
    }

    public function roleVersion(object $role): string
    {
        return hash('sha256',json_encode([$role,DB::table('role_permissions')->where('role_id',$role->id)->orderBy('permission_id')->pluck('permission_id')->all()],JSON_THROW_ON_ERROR));
    }

    public function userVersion(object $user,int $project): string
    {
        return hash('sha256',json_encode([$user,DB::table('user_project_roles')->where('user_id',$user->id)->where('project_id',$project)->orderBy('role_id')->pluck('role_id')->all()],JSON_THROW_ON_ERROR));
    }

    public function canEditRole(object $role, User $actor,int $project): bool
    {
        return (int)$role->project_id===$project && !$role->is_protected && !DB::table('role_permissions')->where('role_id',$role->id)->whereNotIn('permission_id',$this->permissions($actor,$project))->exists();
    }

    public function canEditUser(int $user, User $actor,int $project): bool
    {
        if($user===$actor->id || DB::table('project_subscriptions')->where('project_id',$project)->where('admin_user_id',$user)->exists())return false;
        if(DB::table('user_global_roles')->where('user_id',$user)->exists() || DB::table('user_project_roles')->where('user_id',$user)->where('project_id','<>',$project)->exists())return false;
        if(DB::table('member_profiles')->where('user_id',$user)->where('project_id','<>',$project)->exists())return false;
        if(!DB::table('user_project_roles')->where('user_id',$user)->where('project_id',$project)->exists())return false;
        return !DB::table('user_project_roles as a')->join('role_permissions as g','g.role_id','=','a.role_id')->where('a.user_id',$user)->where('a.project_id',$project)->whereNotIn('g.permission_id',$this->permissions($actor,$project))->exists();
    }

    public function roleChoices(User $actor,int $project)
    {
        return DB::table('roles')->where('project_id',$project)->where('scope','project')->where('is_protected',false)->orderBy('name')->get()->filter(fn ($role)=>$this->canEditRole($role,$actor,$project))->values();
    }

    public function saveRole(int $project,array $data,User $actor,?int $id=null): int
    {
        return DB::transaction(function () use ($project,$data,$actor,$id) {
            DB::table('projects')->where('id',$project)->lockForUpdate()->first();
            $record=$id ? DB::table('roles')->where('project_id',$project)->where('id',$id)->lockForUpdate()->first() : null;
            if($id) {
                abort_unless($record,404);abort_unless($this->canEditRole($record,$actor,$project),403);
                $this->assertVersion($this->roleVersion($record),$data['version']);
            }
            $ids=array_map('intval',$data['permissions'] ?? []);
            $codes=DB::table('permissions')->whereIn('id',$ids)->pluck('code')->all();
            $dependencies=['admin.access','projects.view'];
            foreach($codes as $code) {
                $view=explode('.',$code)[0].'.view';
                if(in_array($view,AccessManagement::PROJECT_PERMISSIONS,true))$dependencies[]=$view;
            }
            $ids=array_values(array_unique([...$ids,...DB::table('permissions')->whereIn('code',$dependencies)->pluck('id')->map(fn ($id)=>(int)$id)->all()]));
            if(array_diff($ids,$this->permissions($actor,$project)))throw ValidationException::withMessages(['permissions'=>'You can only grant project permissions that you hold yourself.']);
            if(DB::table('roles')->where('project_id',$project)->where('name',$data['name'])->when($id,fn ($q)=>$q->where('id','<>',$id))->exists())throw ValidationException::withMessages(['name'=>'A role with this name already exists in this project.']);
            $id=$id ?? DB::table('roles')->insertGetId(['project_id'=>$project,'code'=>'project_'.$project.'_'.Str::lower(Str::random(16)),'name'=>$data['name'],'scope'=>'project']);
            DB::table('roles')->where('id',$id)->update(['name'=>$data['name']]);
            DB::table('role_permissions')->where('role_id',$id)->delete();
            foreach($ids as $permission)DB::table('role_permissions')->insert(['role_id'=>$id,'permission_id'=>$permission]);
            $this->audit($actor,$project,$record ? 'project.role_updated' : 'project.role_created','role',$id,['permission_ids'=>$ids]);
            return $id;
        },3);
    }

    public function saveUser(int $project,array $data,User $actor,?int $id=null): int
    {
        return DB::transaction(function () use ($project,$data,$actor,$id) {
            DB::table('projects')->where('id',$project)->lockForUpdate()->first();
            $record=$id ? DB::table('users')->where('id',$id)->lockForUpdate()->first() : null;
            if($id) {
                abort_unless($record && DB::table('user_project_roles')->where('user_id',$id)->where('project_id',$project)->exists(),404);
                abort_unless($this->canEditUser($id,$actor,$project),403);
                $this->assertVersion($this->userVersion($record,$project),$data['version']);
            }
            $roles=array_map('intval',$data['roles']);
            $choices=$this->roleChoices($actor,$project)->pluck('id')->map(fn ($id)=>(int)$id)->all();
            if(array_diff($roles,$choices))throw ValidationException::withMessages(['roles'=>'Choose roles belonging to this project within your own permission level.']);
            if(!$id) {
                $user=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);$id=(int)$user->id;
            }
            $fields=['name'=>$data['name'],'email'=>$data['email'],'account_active'=>(bool)$data['account_active'],'updated_at'=>now()];
            if($record && $record->email!==$data['email'])$fields['email_verified_at']=null;
            if($record && !empty($data['password'])){$fields['password']=Hash::make($data['password']);$fields['remember_token']=null;}
            DB::table('users')->where('id',$id)->update($fields);
            DB::table('user_project_roles')->where('project_id',$project)->where('user_id',$id)->whereNotIn('role_id',$roles)->delete();
            foreach($roles as $role)DB::table('user_project_roles')->insertOrIgnore(['project_id'=>$project,'user_id'=>$id,'role_id'=>$role,'role_scope'=>'project','assigned_at'=>now()]);
            if($record && (!$data['account_active'] || !empty($data['password'])))DB::table('sessions')->where('user_id',$id)->delete();
            $this->audit($actor,$project,$record ? 'project.user_updated' : 'project.user_created','user',$id,['role_ids'=>$roles,'account_active'=>(bool)$data['account_active']]);
            return $id;
        },3);
    }

    private function assertVersion(string $current,string $submitted): void
    {
        abort_unless(hash_equals($current,$submitted),409,'This record changed. Close and reopen the drawer before saving.');
    }

    private function audit(User $actor,int $project,string $action,string $type,int $id,array $details): void
    {
        DB::table('access_activity_logs')->insert(['actor_user_id'=>$actor->id,'action'=>$action,'subject_type'=>$type,'subject_id'=>$id,'details'=>json_encode(['project_id'=>$project]+$details,JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
}
