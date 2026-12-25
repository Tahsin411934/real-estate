<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('materials',function (Blueprint $t) {
            $t->unsignedBigInteger('valuation_rate_minor')->nullable();
            $t->decimal('reorder_level',16,3)->nullable();
        });
    }
    public function down(): void {}
};
