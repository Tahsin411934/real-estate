<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasIndex('properties', ['project_id', 'id'], 'unique')) {
            Schema::table('properties', fn (Blueprint $table) => $table->unique(['project_id', 'id'], 'uq_properties_project_id'));
        }
        if (!Schema::hasTable('property_bookings')) {
            Schema::create('property_bookings', function (Blueprint $table) {
                $table->id();
                $table->string('booking_number', 40)->unique();
                $table->foreignId('project_id')->constrained()->restrictOnDelete();
                $table->foreignId('property_id');
                // Retained for compatibility with the existing finance schema.
                $table->foreignId('customer_profile_id')->constrained('member_profiles')->restrictOnDelete();
                $table->unsignedBigInteger('inquiry_id')->nullable();
                $table->decimal('agreed_price', 16, 2);
                $table->string('status', 16)->default('confirmed');
                $table->foreignId('booked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('booked_at')->useCurrent();
                $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('cancellation_reason')->nullable();
                $table->unsignedBigInteger('active_property_id')
                    ->nullable()->storedAs("CASE WHEN status = 'confirmed' THEN property_id ELSE NULL END")->unique();
                $table->foreign(['project_id', 'property_id'])->references(['project_id', 'id'])->on('properties')->restrictOnDelete();
                $table->unique(['id', 'project_id', 'property_id', 'customer_profile_id'], 'uq_bookings_sale_reference');
                $table->index(['project_id', 'status', 'booked_at']);
                $table->index(['customer_profile_id', 'booked_at']);
            });
        }
        // Complete an adopted table or a partially applied MySQL DDL migration.
        foreach ([
            ['booking_number'], ['active_property_id'], ['id', 'project_id', 'property_id', 'customer_profile_id'],
        ] as $index => $columns) {
            if (!Schema::hasIndex('property_bookings', $columns, 'unique')) {
                Schema::table('property_bookings', fn (Blueprint $table) => $table->unique($columns, 'uq_booking_module_'.$index));
            }
        }
        foreach ([['project_id', 'status', 'booked_at'], ['customer_profile_id', 'booked_at']] as $index => $columns) {
            if (!Schema::hasIndex('property_bookings', $columns)) {
                Schema::table('property_bookings', fn (Blueprint $table) => $table->index($columns, 'ix_booking_module_'.$index));
            }
        }
        $hasPropertyForeignKey = collect(Schema::getForeignKeys('property_bookings'))
            ->contains(fn ($foreign) => $foreign['columns'] === ['project_id', 'property_id']);
        if (!$hasPropertyForeignKey) {
            Schema::table('property_bookings', fn (Blueprint $table) => $table
                ->foreign(['project_id', 'property_id'])->references(['project_id', 'id'])->on('properties')->restrictOnDelete());
        }
        if (Schema::hasTable('permissions')) {
            foreach (['view' => 'View property bookings', 'manage' => 'Confirm and cancel property bookings'] as $action => $label) {
                DB::table('permissions')->insertOrIgnore(['code' => 'bookings.'.$action, 'name' => $label]);
                $permission = DB::table('permissions')->where('code', 'bookings.'.$action)->value('id');
                foreach (DB::table('roles')->where('code', 'administrator')->pluck('id') as $role) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
                }
            }
        }
    }

    public function down(): void
    {
        // Bookings may already be referenced by completed sales and receipts.
    }
};
