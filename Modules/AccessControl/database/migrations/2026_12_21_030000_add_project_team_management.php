<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AccessControl\Services\AccessManagement;
use Modules\AccessControl\Services\ProjectRoles;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('roles',function (Blueprint $t) {
            $t->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $t->boolean('is_protected')->default(false);$t->index(['project_id','scope']);
        });
        DB::table('permissions')->insertOrIgnore(['code'=>'team.manage','name'=>'Manage project users and roles']);
        $permission=DB::table('permissions')->where('code','team.manage')->value('id');
        $rootRoles=DB::table('role_permissions as g')->join('permissions as p','p.id','=','g.permission_id')->where('p.code','access.manage')->pluck('g.role_id');
        foreach($rootRoles as $role)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$role,'permission_id'=>$permission]);
        DB::transaction(function () {
            foreach(DB::table('user_project_roles')->orderBy('project_id')->get() as $assignment) {
                $role=ProjectRoles::copy($assignment->role_id,$assignment->project_id);
                if($role===$assignment->role_id)continue;
                DB::table('user_project_roles')->insertOrIgnore(['user_id'=>$assignment->user_id,'project_id'=>$assignment->project_id,'role_id'=>$role,'role_scope'=>'project','assigned_at'=>$assignment->assigned_at]);
                DB::table('user_project_roles')->where('user_id',$assignment->user_id)->where('project_id',$assignment->project_id)->where('role_id',$assignment->role_id)->delete();
            }
            foreach(DB::table('project_subscriptions')->get() as $s) {
                $role=DB::table('roles as r')->join('user_project_roles as a','a.role_id','=','r.id')->where('a.user_id',$s->admin_user_id)->where('a.project_id',$s->project_id)->where('r.project_id',$s->project_id)->orderBy('r.id')->value('r.id');
                if(!$role) {
                    $role=DB::table('roles')->insertGetId(['code'=>'project_'.$s->project_id.'_administrator','name'=>'Project Administrator','scope'=>'project','project_id'=>$s->project_id,'is_protected'=>true]);
                    DB::table('user_project_roles')->insert(['user_id'=>$s->admin_user_id,'project_id'=>$s->project_id,'role_id'=>$role,'role_scope'=>'project']);
                }
                DB::table('roles')->where('id',$role)->update(['is_protected'=>true]);
                foreach(DB::table('permissions')->whereIn('code',AccessManagement::PROJECT_PERMISSIONS)->pluck('id') as $id)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$role,'permission_id'=>$id]);
                ProjectRoles::defaults($s->project_id);
            }
        },3);
    }

    public function down(): void
    {
        throw new RuntimeException('Keep project-owned roles and their audit history. Restore a pre-migration database backup to reverse this ownership migration.');
    }
};
