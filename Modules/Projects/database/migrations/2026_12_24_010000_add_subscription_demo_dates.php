<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('project_subscriptions', fn (Blueprint $table) => $table->date('free_demo_until')->nullable());
    }

    public function down(): void
    {
        Schema::table('project_subscriptions', fn (Blueprint $table) => $table->dropColumn('free_demo_until'));
    }
};
