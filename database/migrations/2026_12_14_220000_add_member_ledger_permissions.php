<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        foreach (['view' => 'View member agreement ledgers', 'export' => 'Export member ledgers'] as $action => $name) {
            DB::table('permissions')->insertOrIgnore(['code' => 'ledger.'.$action, 'name' => $name]);
            $permission = DB::table('permissions')->where('code', 'ledger.'.$action)->value('id');
            foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
            }
        }
    }

    public function down(): void {}
};
