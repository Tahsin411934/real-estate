<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('properties', fn (Blueprint $t) => $t->decimal('price_per_sqft', 12, 2)->nullable()); }
    public function down(): void { Schema::table('properties', fn (Blueprint $t) => $t->dropColumn('price_per_sqft')); }
};
