<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('project_subscription_invoices', function (Blueprint $t) {
            $t->index(['period_on','subscription_id'],'subscription_invoices_period_report_idx');
            $t->index(['paid_at','subscription_id'],'subscription_invoices_paid_report_idx');
        });
    }
    public function down(): void {
        Schema::table('project_subscription_invoices', function (Blueprint $t) {
            $t->dropIndex('subscription_invoices_period_report_idx');
            $t->dropIndex('subscription_invoices_paid_report_idx');
        });
    }
};
