<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccessManagement
{
    public const PROJECT_PERMISSIONS = ['admin.access', 'projects.view', 'projects.manage', 'inventory.view', 'inventory.manage', 'bookings.view', 'bookings.manage', 'sales.view', 'sales.manage', 'installments.view', 'installments.manage', 'payments.view', 'payments.manage', 'payments.reverse', 'ledger.view', 'ledger.export', 'ownership.view', 'ownership.manage'];

    public function change(User $actor, string $action, string $type, int $id, Closure $change): mixed
    {
        return DB::transaction(function () use ($actor, $action, $type, $id, $change) {
            // Serialize access changes before checking administrator continuity.
            DB::table('roles')->orderBy('id')->lockForUpdate()->get();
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
                'subject_id' => $id ?: (int) $result, 'details' => json_encode(['result' => 'saved']), 'created_at' => now(),
            ]);
            return $result;
        }, 3);
    }
}
