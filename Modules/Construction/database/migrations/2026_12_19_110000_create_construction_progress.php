<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('construction_milestones', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->string('title', 180); $t->string('stage', 32); $t->text('description')->nullable();
            $t->date('starts_on')->nullable(); $t->date('target_on'); $t->date('completed_on')->nullable();
            $t->unsignedTinyInteger('progress')->default(0); $t->string('status', 20)->default('planned');
            $t->timestamp('published_at')->nullable(); $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('lock_version')->default(1); $t->timestamps();
            $t->unique(['project_id', 'id']); $t->index(['project_id', 'status', 'target_on']);
        });
        Schema::create('construction_updates', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('milestone_id')->nullable();
            $t->foreign(['project_id', 'milestone_id'])->references(['project_id', 'id'])->on('construction_milestones')->restrictOnDelete();
            $t->string('title', 180); $t->text('body'); $t->date('observed_on');
            $t->timestamp('published_at')->nullable(); $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('lock_version')->default(1); $t->timestamps(); $t->index(['project_id', 'published_at', 'observed_on']);
        });
        Schema::create('construction_images', function (Blueprint $t) {
            $t->id(); $t->foreignId('update_id')->constrained('construction_updates')->restrictOnDelete();
            $t->string('path'); $t->unsignedInteger('sort_order')->default(0); $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('construction_activity', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('subject_type', 16); $t->unsignedBigInteger('subject_id'); $t->string('action', 32);
            $t->json('changes'); $t->timestamp('created_at')->useCurrent(); $t->index(['project_id', 'subject_type', 'subject_id'], 'construction_activity_subject');
        });
        if (DB::getDriverName() === 'mysql') DB::statement("ALTER TABLE construction_milestones ADD CONSTRAINT construction_milestone_state CHECK (progress BETWEEN 0 AND 100 AND ((status = 'completed' AND progress = 100 AND completed_on IS NOT NULL) OR (status IN ('planned','in_progress','on_hold') AND progress < 100 AND completed_on IS NULL)) AND (status <> 'planned' OR progress = 0))");
        foreach (['view', 'manage', 'publish'] as $action) {
            $code = 'construction.'.$action;
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'name' => 'Construction '.ucfirst($action)]);
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            $roles = DB::table('roles')->where('scope', 'global')->whereExists(fn ($q) => $q->selectRaw('1')->from('role_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')->whereColumn('rp.role_id', 'roles.id')->where('p.code', 'access.manage'))->pluck('id');
            foreach ($roles as $role) DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
        }
    }

    public function down(): void
    {
        foreach (['construction_activity', 'construction_images', 'construction_updates', 'construction_milestones'] as $table) Schema::dropIfExists($table);
        $ids = DB::table('permissions')->where('code', 'like', 'construction.%')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
