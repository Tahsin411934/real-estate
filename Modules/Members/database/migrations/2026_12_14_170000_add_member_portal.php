<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_profiles') && ! Schema::hasTable('member_profiles')) {
            Schema::rename('customer_profiles', 'member_profiles');
            Schema::table('member_profiles', fn (Blueprint $table) => $table->renameColumn('customer_code', 'member_code'));
        } elseif (! Schema::hasTable('member_profiles')) {
            Schema::create('member_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
                $table->string('member_code', 32)->unique();
                $table->string('full_name', 160);
                $table->string('contact_email', 254)->nullable();
                $table->string('phone', 32)->nullable()->index();
                $table->string('address')->nullable();
                $table->string('status', 16)->default('active');
                $table->timestamps();
                $table->index(['status', 'full_name']);
            });
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('member_portal_status', 16)->nullable();
            $table->timestamp('member_invited_at')->nullable();
        });
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View members', 'manage' => 'Manage members and portal access'] as $action => $label) {
                $id = DB::table('permissions')->insertGetId(['code' => 'members.'.$action, 'name' => $label]);
                $roles = DB::table('roles')->where('code', 'administrator')->pluck('id');
                foreach ($roles as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $id]);
                }
            }
        }
    }

    public function down(): void
    {
        // Keep member identities and their financial references when rolling back.
    }
};
