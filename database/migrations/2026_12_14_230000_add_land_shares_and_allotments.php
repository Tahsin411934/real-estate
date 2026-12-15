<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('total_land_shares', 14, 4)->nullable();
        });
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('land_share_quantity', 14, 4)->nullable();
        });
        Schema::create('land_share_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained('property_sales')->restrictOnDelete();
            $table->decimal('quantity', 14, 4);
            $table->date('allocated_on');
            $table->string('deed_number', 100)->nullable();
            $table->date('registered_on')->nullable();
            $table->string('registration_office', 180)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['registered_on', 'id']);
        });
        Schema::create('unit_allotments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained('property_sales')->restrictOnDelete();
            $table->string('allotment_number', 40)->unique();
            $table->date('allotted_on');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['allotted_on', 'id']);
        });
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View land shares and unit allotments', 'manage' => 'Manage land shares and unit allotments'] as $action => $label) {
                DB::table('permissions')->insertOrIgnore(['code' => 'ownership.'.$action, 'name' => $label]);
                $id = DB::table('permissions')->where('code', 'ownership.'.$action)->value('id');
                foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $id]);
                }
            }
        }
    }

    public function down(): void
    {
        // Preserve recorded allocations and registration history.
    }
};
