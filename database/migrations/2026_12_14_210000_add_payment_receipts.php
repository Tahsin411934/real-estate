<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_payments')) {
            Schema::create('sale_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained('property_sales')->restrictOnDelete();
                $table->string('payment_number', 40)->unique();
                $table->decimal('amount', 16, 2);
                $table->string('method', 20);
                $table->string('external_reference', 100)->nullable();
                $table->date('received_on');
                $table->timestamp('recorded_at')->useCurrent();
                $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unique(['sale_id', 'id']);
                $table->index(['sale_id', 'received_on', 'id']);
            });
        }
        if (!Schema::hasColumn('sale_payments', 'request_key')) {
            Schema::table('sale_payments', fn (Blueprint $table) => $table->uuid('request_key')->nullable()->unique());
        }
        if (!Schema::hasIndex('sale_payments', ['sale_id', 'id'], 'unique')) {
            Schema::table('sale_payments', fn (Blueprint $table) => $table->unique(['sale_id', 'id']));
        }
        if (!Schema::hasTable('sale_payment_allocations')) {
            Schema::create('sale_payment_allocations', function (Blueprint $table) {
                $table->unsignedBigInteger('payment_id');
                $table->unsignedBigInteger('installment_id');
                $table->unsignedBigInteger('sale_id');
                $table->decimal('amount', 16, 2);
                $table->primary(['payment_id', 'installment_id']);
                $table->foreign(['sale_id', 'payment_id'])->references(['sale_id', 'id'])->on('sale_payments')->restrictOnDelete();
                $table->foreign(['sale_id', 'installment_id'])->references(['sale_id', 'id'])->on('sale_installments')->restrictOnDelete();
            });
        }
        if (!Schema::hasTable('money_receipts')) {
            Schema::create('money_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->unique()->constrained('sale_payments')->restrictOnDelete();
                $table->string('receipt_number', 40)->unique();
                $table->timestamp('issued_at')->useCurrent();
            });
        }
        if (!Schema::hasTable('sale_payment_reversals')) {
            Schema::create('sale_payment_reversals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->unique()->constrained('sale_payments')->restrictOnDelete();
                $table->string('reason');
                $table->timestamp('reversed_at')->useCurrent();
                $table->foreignId('reversed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View payments and receipts', 'manage' => 'Record payments', 'reverse' => 'Reverse payments'] as $action => $name) {
                DB::table('permissions')->insertOrIgnore(['code' => 'payments.'.$action, 'name' => $name]);
                $id = DB::table('permissions')->where('code', 'payments.'.$action)->value('id');
                foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $id]);
                }
            }
        }
    }

    public function down(): void {}
};
