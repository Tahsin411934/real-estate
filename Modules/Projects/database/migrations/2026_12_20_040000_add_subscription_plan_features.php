<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->json('features')->nullable());
        Schema::table('project_subscriptions', fn (Blueprint $t) => $t->json('plan_features')->nullable());
    }
    public function down(): void {
        Schema::table('project_subscriptions', fn (Blueprint $t) => $t->dropColumn('plan_features'));
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropColumn('features'));
    }
};
