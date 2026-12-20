<?php

namespace Modules\AccessControl\Http\Controllers\Admin;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AccessManagement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class AccessController
{
    public function users() { return view('accesscontrol::admin.access.users'); }
    public function usersData()
    {
        return DataTables::of(User::query()->select('id', 'name', 'email', 'account_active', 'created_at'))
            ->editColumn('account_active', fn ($u) => view('components.admin.status-badge', ['active' => $u->account_active])->render())
            ->filterColumn('account_active', fn ($query, $keyword) => $query->whereRaw("CASE WHEN account_active = 1 THEN 'Active' ELSE 'Inactive' END LIKE ?", ['%'.$keyword.'%']))
            ->addColumn('actions', fn ($u) => '<a class="row-action-btn" href="'.e(route('admin.access.users.edit', $u->id)).'">Edit access</a>')
            ->rawColumns(['actions', 'account_active'])->toJson();
    }
    public function userForm(?User $user = null)
    {
        $user ??= new User(['account_active' => true]);
        return view('accesscontrol::admin.access.user-form', [
            'record' => $user, 'roles' => DB::table('roles')->where('scope', 'global')->orderBy('name')->get(),
            'assigned' => $user->exists ? DB::table('user_global_roles')->where('user_id', $user->id)->pluck('role_id')->all() : [],
        ]);
    }
    public function saveUser(Request $request, AccessManagement $manager, ?User $user = null)
    {
        if (is_string($request->input('email'))) $request->merge(['email' => strtolower(trim($request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers()],
            'account_active' => ['required', 'boolean'],
            'roles' => ['nullable', 'array', 'max:100'],
            'roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')->where('scope', 'global')],
        ]);
        if ($user?->id === $request->user()->id && !$request->boolean('account_active')) {
            throw ValidationException::withMessages(['account_active' => 'You cannot deactivate your own account.']);
        }
        $id = $manager->change($request->user(), $user ? 'user.updated' : 'user.created', 'user', $user?->id ?? 0, function () use ($data, $user) {
            $record = $user ? User::whereKey($user->id)->lockForUpdate()->firstOrFail() : new User();
            $record->forceFill(['name' => $data['name'], 'email' => strtolower($data['email']), 'account_active' => (bool) $data['account_active']]);
            if ($record->isDirty('email')) $record->email_verified_at = null;
            if (!empty($data['password'])) $record->password = $data['password'];
            if (!empty($data['password']) || !$record->account_active) $record->remember_token = Str::random(60);
            $record->save();
            DB::table('user_global_roles')->where('user_id', $record->id)->delete();
            foreach ($data['roles'] ?? [] as $role) DB::table('user_global_roles')->insert(['user_id' => $record->id, 'role_id' => $role, 'role_scope' => 'global', 'assigned_at' => now()]);
            if (!empty($data['password']) || !$record->account_active) DB::table('sessions')->where('user_id', $record->id)->delete();
            return $record->id;
        });
        return redirect()->route('admin.access.users.edit', $id)->with('access_success', 'User account and global roles saved.');
    }
    public function roles() { return view('accesscontrol::admin.access.roles'); }
    public function rolesData()
    {
        return DataTables::of(DB::table('roles')->select('id', 'code', 'name', 'scope'))
            ->addColumn('actions', fn ($r) => '<a class="row-action-btn" href="'.e(route('admin.access.roles.edit', $r->id)).'">Edit permissions</a>')
            ->rawColumns(['actions'])->toJson();
    }
    public function roleForm(?int $role = null)
    {
        $record = $role ? DB::table('roles')->where('id', $role)->first() : null;
        abort_if($role && !$record, 404);
        return view('accesscontrol::admin.access.role-form', [
            'record' => $record, 'permissions' => DB::table('permissions')->orderBy('code')->get()->groupBy(fn ($p) => explode('.', $p->code)[0]),
            'assigned' => $role ? DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->all() : [],
        ]);
    }
    public function saveRole(Request $request, AccessManagement $manager, ?int $role = null)
    {
        $record = $role ? DB::table('roles')->where('id', $role)->first() : null;
        abort_if($role && !$record, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [$role ? 'sometimes' : 'required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('roles')->ignore($role)],
            'scope' => [$role ? 'sometimes' : 'required', Rule::in(['global', 'project'])],
            'permissions' => ['nullable', 'array', 'max:100'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        if ($record && (($data['scope'] ?? $record->scope) !== $record->scope || ($data['code'] ?? $record->code) !== $record->code)) {
            throw ValidationException::withMessages(['scope' => 'An existing role code and scope cannot be changed.']);
        }
        $scope = $record?->scope ?? $data['scope'];
        if ($scope === 'project' && DB::table('permissions')->whereIn('id', $data['permissions'] ?? [])->whereNotIn('code', AccessManagement::PROJECT_PERMISSIONS)->exists()) {
            throw ValidationException::withMessages(['permissions' => 'Project roles cannot receive global account, member or access management permissions.']);
        }
        $id = $manager->change($request->user(), $role ? 'role.updated' : 'role.created', 'role', $role ?? 0, function () use ($data, $role) {
            $id = $role ?? DB::table('roles')->insertGetId(['code' => $data['code'], 'name' => $data['name'], 'scope' => $data['scope']]);
            DB::table('roles')->where('id', $id)->update(['name' => $data['name']]);
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($data['permissions'] ?? [] as $permission) DB::table('role_permissions')->insert(['role_id' => $id, 'permission_id' => $permission]);
            return $id;
        });
        return redirect()->route('admin.access.roles.edit', $id)->with('access_success', 'Role permissions saved.');
    }
    public function projects(Request $request)
    {
        $request->validate(['user' => ['nullable', 'integer', 'exists:users,id']]);
        $selected = $request->filled('user') ? User::findOrFail($request->integer('user')) : null;
        return view('accesscontrol::admin.access.projects', [
            'selected' => $selected, 'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'projects' => DB::table('projects')->orderBy('name')->get(['id', 'name']),
            'roles' => DB::table('roles')->where('scope', 'project')->orderBy('name')->get(),
        ]);
    }
    public function projectsData(Request $request)
    {
        $request->validate(['user' => ['required', 'integer', 'exists:users,id']]);
        return DataTables::of(DB::table('user_project_roles as a')->join('projects as p', 'p.id', '=', 'a.project_id')
            ->join('roles as r', 'r.id', '=', 'a.role_id')->where('a.user_id', $request->integer('user'))
            ->select('a.project_id', 'a.role_id', 'p.name as project', 'r.name as role', 'a.assigned_at'))->toJson();
    }
    public function grant(Request $request, AccessManagement $manager)
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'project_id' => ['required', 'integer', 'exists:projects,id'], 'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('scope', 'project')->where(fn ($q)=>$q->whereNull('project_id')->orWhere('project_id',$request->input('project_id')))]]);
        $manager->change($request->user(), 'project.access.granted', 'user', (int) $data['user_id'], function () use ($data) {
            DB::table('users')->where('id',$data['user_id'])->lockForUpdate()->first();
            if(DB::table('user_global_roles')->where('user_id',$data['user_id'])->exists() || DB::table('user_project_roles')->where('user_id',$data['user_id'])->where('project_id','<>',$data['project_id'])->exists()
                || DB::table('member_profiles')->where('user_id',$data['user_id'])->where('project_id','<>',$data['project_id'])->exists())throw ValidationException::withMessages(['user_id'=>'A tenant account can belong to only one project. Use a separate account for another project.']);
            $data['role_id']=\Modules\AccessControl\Services\ProjectRoles::copy($data['role_id'],$data['project_id']);
            DB::table('user_project_roles')->updateOrInsert($data, ['role_scope' => 'project', 'assigned_at' => now()]);
        });
        return redirect()->route('admin.access.projects', ['user' => $data['user_id']])->with('access_success', 'Project role assigned.');
    }
    public function revoke(Request $request, AccessManagement $manager)
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'project_id' => ['required', 'integer', 'exists:projects,id'], 'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('scope', 'project')]]);
        $role=DB::table('roles')->where('id',$data['role_id'])->first();
        if($role->project_id===null)$data['role_id']=DB::table('roles')->where('code','project_'.$data['project_id'].'_role_'.$role->id)->value('id') ?? $role->id;
        $manager->change($request->user(), 'project.access.revoked', 'user', (int) $data['user_id'], fn () => DB::table('user_project_roles')->where($data)->delete());
        return redirect()->route('admin.access.projects', ['user' => $data['user_id']])->with('access_success', 'Project role removed.');
    }
    public function activity() { return view('accesscontrol::admin.access.activity'); }
    public function activityData()
    {
        return DataTables::of(DB::table('access_activity_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_user_id')
            ->select('a.id', 'u.name as actor', 'a.action', 'a.subject_type', 'a.subject_id', 'a.created_at'))->toJson();
    }
}
