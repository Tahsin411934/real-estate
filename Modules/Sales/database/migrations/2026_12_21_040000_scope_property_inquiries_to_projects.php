<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('contact_messages',fn (Blueprint $t)=>$t->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete());
    }
    public function down(): void
    {
        Schema::table('contact_messages',function (Blueprint $t) {$t->dropForeign(['project_id']);$t->dropColumn('project_id');});
    }
};
