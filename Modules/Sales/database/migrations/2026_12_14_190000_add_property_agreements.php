<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('property_sales')) {
            Schema::create('property_sales', function (Blueprint $table) {
                $table->id();
                $table->string('sale_number', 40)->unique();
                $table->foreignId('booking_id')->unique();
                $table->foreignId('project_id');
                $table->foreignId('property_id')->unique();
                $table->foreignId('customer_profile_id');
                $table->decimal('sale_price', 16, 2);
                $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sold_at')->useCurrent();
                $table->foreign(['booking_id', 'project_id', 'property_id', 'customer_profile_id'], 'fk_sale_booking_reference')
                    ->references(['id', 'project_id', 'property_id', 'customer_profile_id'])->on('property_bookings')->restrictOnDelete();
                $table->index(['project_id', 'sold_at']);
                $table->index(['customer_profile_id', 'sold_at']);
            });
        }
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View sale agreements', 'manage' => 'Create sale agreements'] as $action => $label) {
                DB::table('permissions')->insertOrIgnore(['code' => 'sales.'.$action, 'name' => $label]);
                $id = DB::table('permissions')->where('code', 'sales.'.$action)->value('id');
                foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $id]);
                }
            }
        }
    }

    public function down(): void
    {
        // Agreements may be referenced by installments and receipts.
    }
};
