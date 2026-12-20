<?php

namespace Modules\AccessControl\Services;

use Modules\AccessControl\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAccess
{
    private array $permissions = [];

    public function canEnter(User $user): bool
    {
        return $this->hasGlobal($user, 'admin.access')
            || $this->grants($user)->contains('code', 'admin.access');
    }

    public function hasGlobal(User $user, string $permission): bool
    {
        if (!in_array($permission, ['admin.access', 'access.manage'], true) && $this->workspaceProjectId($user) !== null) return false;
        return $this->grants($user)->contains(
            fn ($grant) => $grant->project_id === null && $grant->code === $permission
        );
    }

    public function visibleProjects(User $user): Builder
    {
        $ids = $this->projectIds($user, 'projects.view');
        $query = DB::table('projects');

        return $ids === null ? $query : $query->whereIn('id', $ids);
    }

    /** Null means this user has the permission across all projects. */
    public function projectIds(User $user, string $permission): ?array
    {
        $workspace = $this->workspaceProjectId($user);
        if ($workspace !== null) {
            $granted = in_array($permission, AccessManagement::PROJECT_PERMISSIONS, true) && $this->grants($user)->contains(fn ($grant) => $grant->project_id === null && $grant->code === $permission);
            return $granted ? [$workspace] : [];
        }
        $hasGlobalEntry = $this->hasGlobal($user, 'admin.access');
        $hasGlobalPermission = $this->hasGlobal($user, $permission);

        if ($hasGlobalEntry && $hasGlobalPermission) {
            if($this->hasGlobal($user,'access.manage')) return null;
            $all=DB::table('projects')->pluck('id')->map(fn ($id)=>(int)$id)->all();
            $blocked=app(\Modules\Projects\Services\SubscriptionAccess::class)->blockedProjectIds($all);
            $context=request()->user()?->getKey()===$user->getKey() ? request()->attributes->get('buildself.project_id') : null;
            if($context) return in_array((int)$context,$blocked,true) ? [] : [(int)$context];
            return $blocked ? array_values(array_diff($all,$blocked)) : null;
        }

        $ids = $this->grants($user)
            ->whereNotNull('project_id')
            ->groupBy('project_id')
            ->filter(fn (Collection $grants) => ($hasGlobalEntry || $grants->contains('code', 'admin.access'))
                && ($hasGlobalPermission || $grants->contains('code', $permission)))
            ->keys()->map(fn ($id) => (int) $id)->all();
        $context=request()->user()?->getKey()===$user->getKey() ? request()->attributes->get('buildself.project_id') : null;
        if($context)$ids=array_values(array_intersect($ids,[(int)$context]));
        return array_values(array_diff($ids,app(\Modules\Projects\Services\SubscriptionAccess::class)->blockedProjectIds($ids)));
    }

    public function workspaceProjectId(User $user): ?int
    {
        $request = request();
        if (!$request->hasSession() || !$request->is('admin', 'admin/*') || $request->user()?->getKey() !== $user->getKey()) return null;
        foreach (['admin.access', 'access.manage'] as $permission) {
            if (!$this->grants($user)->contains(fn ($grant) => $grant->project_id === null && $grant->code === $permission)) return null;
        }
        $id = $request->session()->get('platform.workspace_project_id');
        if (!is_int($id) || $id < 1) return null;
        $key = 'buildself.workspace.'.$id;
        if (!$request->attributes->has($key)) $request->attributes->set($key, DB::table('projects')->where('id', $id)->exists() ? $id : null);
        return $request->attributes->get($key);
    }

    private function grants(User $user): Collection
    {
        return $this->permissions[$user->getKey()] ??= $this->loadGrants($user);
    }

    private function loadGrants(User $user): Collection
    {
        if (! Schema::hasTable('user_global_roles') || ! Schema::hasTable('user_project_roles')) {
            return collect();
        }

        $query = fn (string $table) => DB::table($table.' as assignments')
            ->join('role_permissions as grants', 'grants.role_id', '=', 'assignments.role_id')
            ->join('permissions', 'permissions.id', '=', 'grants.permission_id')
            ->where('assignments.user_id', $user->getKey());

        return $query('user_global_roles')->selectRaw('NULL as project_id, permissions.code')
            ->union($query('user_project_roles')->select('assignments.project_id', 'permissions.code'))
            ->get();
    }
}
