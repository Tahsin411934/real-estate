<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;
        $constraint = DB::selectOne("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND CONSTRAINT_NAME = 'chk_projects_status'");
        if ($constraint) {
            $version = DB::selectOne('SELECT VERSION() as version')->version;
            $drop = str_contains($version, 'MariaDB') ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement("ALTER TABLE projects {$drop} chk_projects_status");
            DB::statement("ALTER TABLE projects ADD CONSTRAINT chk_projects_status CHECK (status IN ('draft','active','upcoming','completed','archived'))");
        }
    }

    public function down(): void {}
};
