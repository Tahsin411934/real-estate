<?php

namespace Modules\AccessControl\Services;

use Illuminate\Support\Facades\DB;

class ProjectRoles
{
    public static function defaults(int $project): void
    {
        if(DB::table('roles')->where('project_id',$project)->where('name','Project Viewer')->exists())return;
        $id=DB::table('roles')->insertGetId(['code'=>'project_'.$project.'_viewer','name'=>'Project Viewer','scope'=>'project','project_id'=>$project]);
        foreach(DB::table('permissions')->whereIn('code',['admin.access','projects.view','inventory.view','construction.view'])->pluck('id') as $permission)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$id,'permission_id'=>$permission]);
    }

    public static function copy(int $role, int $project): int
    {
        $source=DB::table('roles')->where('id',$role)->first();abort_unless($source && $source->scope==='project',422);
        if((int)$source->project_id===$project)return (int)$source->id;
        abort_unless($source->project_id===null,422,'This role belongs to another project.');
        $code='project_'.$project.'_role_'.$role;
        $existing=DB::table('roles')->where('code',$code)->value('id');if($existing)return (int)$existing;
        $id=DB::table('roles')->insertGetId(['code'=>$code,'name'=>$source->name,'scope'=>'project','project_id'=>$project,'is_protected'=>false]);
        foreach(DB::table('role_permissions')->where('role_id',$role)->pluck('permission_id') as $permission)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$id,'permission_id'=>$permission]);
        return $id;
    }
}
