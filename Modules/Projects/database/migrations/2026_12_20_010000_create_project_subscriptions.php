<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('admin_user_id')->constrained('users')->restrictOnDelete();
            $t->string('admin_first_name', 80); $t->string('admin_last_name', 80);
            $t->string('phone', 20)->nullable();
            $t->unsignedBigInteger('monthly_amount_minor');
            $t->date('starts_on'); $t->date('first_due_on');
            $t->timestamps();
        });
        Schema::create('project_subscription_invoices', function (Blueprint $t) {
            $t->id(); $t->foreignId('subscription_id')->constrained('project_subscriptions')->restrictOnDelete();
            $t->date('period_on'); $t->date('due_on'); $t->unsignedBigInteger('amount_minor');
            $t->timestamp('paid_at')->nullable(); $t->foreignId('paid_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('payment_reference', 120)->nullable(); $t->timestamps();
            $t->unique(['subscription_id', 'period_on']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('project_subscription_invoices'); Schema::dropIfExists('project_subscriptions');
    }
};
