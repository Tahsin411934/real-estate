<?php

namespace Modules\Dashboard\Services;

use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;

class ProjectContext
{
    public function current(User $user): ?object
    {
        $access=app(AdminAccess::class);
        if($access->hasGlobal($user,'access.manage') && $access->workspaceProjectId($user)===null)return null;
        $projects=$access->visibleProjects($user)->limit(2)->get();
        return $projects->count()===1 ? $projects->first() : null;
    }

    public function role(User $user, int $project): string
    {
        if(app(AdminAccess::class)->hasGlobal($user,'access.manage'))return 'Super Admin';
        return DB::table('user_project_roles as ur')->join('roles as r','r.id','=','ur.role_id')->where('ur.user_id',$user->id)->where('ur.project_id',$project)->pluck('r.name')->unique()->implode(', ') ?: 'Project Staff';
    }

    public function allows(User $user,int $project,string $permission): bool
    {
        $ids=app(AdminAccess::class)->projectIds($user,$permission);
        return $ids===null || in_array($project,$ids,true);
    }
}
