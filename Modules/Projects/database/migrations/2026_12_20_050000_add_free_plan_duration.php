<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('subscription_plans',fn (Blueprint $t)=>$t->unsignedSmallInteger('duration_months')->nullable());
        Schema::table('project_subscriptions',fn (Blueprint $t)=>$t->date('ends_on')->nullable());
    }
    public function down(): void {
        Schema::table('project_subscriptions',fn (Blueprint $t)=>$t->dropColumn('ends_on'));
        Schema::table('subscription_plans',fn (Blueprint $t)=>$t->dropColumn('duration_months'));
    }
};
