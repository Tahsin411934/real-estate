<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Older installs may already have the business columns from database.sql.
        if (! Schema::hasColumn('projects', 'code')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('code', 32)->nullable()->unique();
                $table->string('name', 160)->nullable();
                $table->string('slug', 180)->nullable()->unique();
                $table->string('address')->nullable();
                $table->string('district', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('draft');
                $table->index(['status', 'district']);
            });

            DB::table('projects')->select('id')->chunkById(250, function ($projects) {
                foreach ($projects as $project) {
                    DB::table('projects')->where('id', $project->id)->update([
                        'code' => 'PRJ-'.$project->id,
                        'name' => 'Project '.$project->id,
                        'slug' => 'project-'.$project->id,
                    ]);
                }
            });

            Schema::table('projects', function (Blueprint $table) {
                $table->string('code', 32)->change();
                $table->string('name', 160)->change();
                $table->string('slug', 180)->change();
            });
        }

        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable();
            $table->unsignedSmallInteger('featured_rank')->nullable();
            $table->index(['status', 'published_at']);
            $table->index(['featured_rank', 'published_at']);
        });

        Schema::create('project_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('path')->unique();
            $table->string('alt_text')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            // Only the selected cover gets true. Other images use NULL.
            $table->boolean('is_cover')->nullable();
            $table->unique(['project_id', 'is_cover']);
            $table->index(['project_id', 'sort_order', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_images');
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
            $table->dropIndex(['featured_rank', 'published_at']);
            $table->dropColumn(['published_at', 'featured_rank']);
        });
    }
};
