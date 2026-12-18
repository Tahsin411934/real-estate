<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles')) Schema::create('roles', function (Blueprint $t) {
            $t->id(); $t->string('code', 64)->unique(); $t->string('name', 100); $t->string('scope', 12); $t->unique(['id', 'scope']);
        });
        if (!Schema::hasTable('permissions')) Schema::create('permissions', function (Blueprint $t) {
            $t->id(); $t->string('code', 100)->unique(); $t->string('name', 160);
        });
        if (!Schema::hasTable('role_permissions')) Schema::create('role_permissions', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete(); $t->foreignId('permission_id')->constrained()->cascadeOnDelete(); $t->primary(['role_id', 'permission_id']);
        });
        if (!Schema::hasTable('user_global_roles')) Schema::create('user_global_roles', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->string('role_scope', 12)->default('global'); $t->timestamp('assigned_at')->useCurrent(); $t->primary(['user_id', 'role_id']);
        });
        if (!Schema::hasTable('user_project_roles')) Schema::create('user_project_roles', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('project_id')->constrained()->restrictOnDelete(); $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->string('role_scope', 12)->default('project'); $t->timestamp('assigned_at')->useCurrent(); $t->primary(['user_id', 'project_id', 'role_id']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->boolean('account_active')->default(true));
        Schema::create('access_activity_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80); $t->string('subject_type', 30); $t->unsignedBigInteger('subject_id');
            $t->json('details')->nullable(); $t->timestamp('created_at')->useCurrent();
        });
        foreach ([
            'admin.access', 'access.manage', 'activity.view', 'projects.view', 'projects.manage',
            'inventory.view', 'inventory.manage', 'members.view', 'members.manage', 'bookings.view', 'bookings.manage',
            'sales.view', 'sales.manage', 'installments.view', 'installments.manage', 'payments.view', 'payments.manage',
            'payments.reverse', 'ledger.view', 'ledger.export', 'ownership.view', 'ownership.manage',
        ] as $code) DB::table('permissions')->insertOrIgnore(['code' => $code, 'name' => ucfirst(str_replace('.', ' ', $code))]);
    }

    public function down(): void
    {
        Schema::dropIfExists('access_activity_logs');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('account_active'));
    }
};
