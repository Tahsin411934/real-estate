<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('buildings')) {
            Schema::create('buildings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->restrictOnDelete();
                $table->string('code', 32);
                $table->string('name', 160);
                $table->timestamps();
                $table->unique(['project_id', 'code']);
                $table->unique(['project_id', 'id']);
            });
        }
        if (! Schema::hasTable('building_floors')) {
            Schema::create('building_floors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id');
                $table->foreignId('building_id');
                $table->smallInteger('level');
                $table->string('label', 80);
                $table->timestamps();
                $table->unique(['building_id', 'level']);
                $table->unique(['project_id', 'id']);
                $table->foreign(['project_id', 'building_id'])->references(['project_id', 'id'])->on('buildings')->restrictOnDelete();
            });
        }
        if (! Schema::hasTable('properties')) {
            Schema::create('properties', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->restrictOnDelete();
                $table->foreignId('building_floor_id')->nullable();
                $table->string('code', 40);
                $table->string('type', 16);
                $table->decimal('area_sqft', 12, 2);
                $table->unsignedTinyInteger('bedrooms')->nullable();
                $table->unsignedTinyInteger('bathrooms')->nullable();
                $table->decimal('asking_price', 16, 2)->nullable();
                $table->string('status', 16)->default('available');
                $table->foreignId('status_changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status_change_reason')->nullable();
                $table->timestamps();
                $table->unique(['project_id', 'code']);
                $table->unique(['project_id', 'id']);
                $table->index(['project_id', 'status', 'type']);
                $table->foreign(['project_id', 'building_floor_id'])->references(['project_id', 'id'])->on('building_floors')->restrictOnDelete();
            });
        }
        if (! Schema::hasTable('property_status_histories')) {
            Schema::create('property_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('property_id')->constrained()->restrictOnDelete();
                $table->string('from_status', 16)->nullable();
                $table->string('to_status', 16);
                $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason')->nullable();
                $table->timestamp('changed_at', 6)->useCurrent();
                $table->index(['property_id', 'changed_at', 'id']);
            });
        }
    }

    public function down(): void
    {
        // Existing installations share these tables with bookings and sales.
        // Preserve inventory records when rolling back this adoption migration.
    }
};
