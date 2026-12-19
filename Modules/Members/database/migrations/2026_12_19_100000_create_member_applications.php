<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->unique()->constrained('member_profiles')->restrictOnDelete();
            $table->string('phone', 32)->unique();
            $table->string('contact_email', 254)->unique();
            $table->string('occupation', 120)->nullable();
            $table->string('city', 100);
            $table->foreignId('preferred_project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('property_interest', 24)->default('undecided');
            $table->string('budget_range', 24)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->timestamp('consented_at');
            $table->timestamp('submitted_at')->useCurrent();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_applications');
    }
};
