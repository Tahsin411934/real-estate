<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_installments')) {
            Schema::create('sale_installments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained('property_sales')->restrictOnDelete();
                $table->unsignedSmallInteger('installment_number');
                $table->date('due_date');
                $table->decimal('amount', 16, 2);
                $table->decimal('paid_amount', 16, 2)->default(0);
                $table->unique(['sale_id', 'installment_number']);
                $table->unique(['sale_id', 'id']);
                $table->index(['sale_id', 'due_date', 'id']);
                $table->index(['due_date', 'sale_id']);
            });
        }
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View installment schedules', 'manage' => 'Manage unpaid installment schedules'] as $action => $label) {
                DB::table('permissions')->insertOrIgnore(['code' => 'installments.'.$action, 'name' => $label]);
                $permission = DB::table('permissions')->where('code', 'installments.'.$action)->value('id');
                foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
                }
            }
        }
    }

    public function down(): void {}
};
