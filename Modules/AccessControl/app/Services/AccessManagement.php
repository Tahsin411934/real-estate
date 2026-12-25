<?php

namespace Modules\AccessControl\Services;

use Modules\AccessControl\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccessManagement
{
    public const PROJECT_PERMISSIONS = ['admin.access', 'team.manage', 'projects.view', 'projects.manage', 'inventory.view', 'inventory.manage', 'members.view', 'members.manage', 'bookings.view', 'bookings.manage', 'sales.view', 'sales.manage', 'installments.view', 'installments.manage', 'finance.view', 'finance.manage', 'payments.view', 'payments.manage', 'payments.reverse', 'ledger.view', 'ledger.export', 'ownership.view', 'ownership.manage', 'materials.view', 'materials.catalog', 'materials.request', 'materials.approve', 'materials.receive', 'materials.issue', 'construction.view', 'construction.manage', 'construction.publish'];

    public function change(User $actor, string $action, string $type, int $id, Closure $change): mixed
    {
        return DB::transaction(function () use ($actor, $action, $type, $id, $change) {
            // Serialize access changes before checking administrator continuity.
            DB::table('roles')->orderBy('id')->lockForUpdate()->get();
            $before = $id ? $this->snapshot($type, $id) : null;
            $result = $change();
            $admins = DB::table('users')->where('account_active', true)
                ->where(fn ($q) => $q->whereNull('member_portal_status')->orWhere('member_portal_status', 'active'));
            foreach (['admin.access', 'access.manage'] as $permission) {
                $admins->whereExists(fn ($q) => $q->selectRaw('1')->from('user_global_roles as ug')
                    ->join('role_permissions as rp', 'rp.role_id', '=', 'ug.role_id')
                    ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                    ->whereColumn('ug.user_id', 'users.id')->where('p.code', $permission));
            }
            if (!$admins->exists()) throw ValidationException::withMessages(['access' => 'Keep at least one active administrator with admin access and access management permissions.']);
            DB::table('access_activity_logs')->insert([
                'actor_user_id' => $actor->id, 'action' => $action, 'subject_type' => $type,
                'subject_id' => $id ?: (int) $result,
                'details' => json_encode(['before' => $before, 'after' => $this->snapshot($type, $id ?: (int) $result)], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            return $result;
        }, 3);
    }

    private function snapshot(string $type, int $id): array
    {
        if ($type === 'role') {
            return ['role' => DB::table('roles')->where('id', $id)->first(['code', 'name', 'scope']),
                'permissions' => DB::table('role_permissions')->where('role_id', $id)->orderBy('permission_id')->pluck('permission_id')->all()];
        }
        return [
            'account' => DB::table('users')->where('id', $id)->first(['name', 'email', 'account_active']),
            'global_roles' => DB::table('user_global_roles')->where('user_id', $id)->orderBy('role_id')->pluck('role_id')->all(),
            'project_roles' => DB::table('user_project_roles')->where('user_id', $id)->orderBy('project_id')->orderBy('role_id')->get(['project_id', 'role_id'])->all(),
        ];
    }
}
