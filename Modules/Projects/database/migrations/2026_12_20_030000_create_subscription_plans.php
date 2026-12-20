<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->unsignedBigInteger('monthly_amount_minor');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();
        });
        Schema::table('project_subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->restrictOnDelete();
            $table->string('plan_name', 120)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('project_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn('plan_name');
        });
        Schema::dropIfExists('subscription_plans');
    }
};
