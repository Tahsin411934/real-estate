<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('project_subscriptions', function (Blueprint $t) {
            $t->unsignedInteger('version')->default(1);
            $t->boolean('is_suspended')->default(false);
            $t->string('access_note',500)->nullable();
            $t->date('billing_starts_on')->nullable();
        });
        Schema::create('project_subscription_terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained('project_subscriptions')->restrictOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained('subscription_plans')->restrictOnDelete();
            $t->string('plan_name',120)->nullable();
            $t->json('plan_features')->nullable();
            $t->unsignedBigInteger('monthly_amount_minor');
            $t->date('starts_on'); $t->date('first_due_on'); $t->date('ends_on')->nullable();
            $t->date('billing_until')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('reason',500)->nullable();
            $t->timestamps();
            $t->index(['subscription_id','starts_on']);
        });
        Schema::table('project_subscription_invoices',function (Blueprint $t) {
            $t->foreignId('term_id')->nullable()->constrained('project_subscription_terms')->restrictOnDelete();
            $t->string('plan_name',120)->nullable();
        });
        DB::table('project_subscriptions')->orderBy('id')->chunkById(100,function ($rows) {
            foreach($rows as $s) {
                $id=DB::table('project_subscription_terms')->insertGetId([
                    'subscription_id'=>$s->id,'plan_id'=>$s->plan_id,'plan_name'=>$s->plan_name,'plan_features'=>$s->plan_features,
                    'monthly_amount_minor'=>$s->monthly_amount_minor,'starts_on'=>$s->starts_on,'first_due_on'=>$s->first_due_on,
                    'ends_on'=>$s->ends_on,'reason'=>'Original subscription','created_at'=>$s->created_at ?? now(),'updated_at'=>now(),
                ]);
                DB::table('project_subscriptions')->where('id',$s->id)->update(['billing_starts_on'=>$s->starts_on]);
                DB::table('project_subscription_invoices')->where('subscription_id',$s->id)->update(['term_id'=>$id,'plan_name'=>$s->plan_name]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('project_subscription_invoices',function (Blueprint $t) {
            $t->dropForeign(['term_id']);$t->dropColumn(['term_id','plan_name']);
        });
        Schema::dropIfExists('project_subscription_terms');
        Schema::table('project_subscriptions',fn (Blueprint $t)=>$t->dropColumn(['version','is_suspended','access_note','billing_starts_on']));
    }
};
