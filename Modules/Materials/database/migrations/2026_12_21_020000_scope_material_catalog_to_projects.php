<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Materials\Support\ProjectCatalogBackfill;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('materials',function (Blueprint $t) {
            $t->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $t->dropUnique(['code']);
            $t->unique(['project_id','code']);$t->unique(['project_id','id']);
        });
        Schema::table('material_stock_movements',function (Blueprint $t) {
            $t->dropForeign(DB::getDriverName()==='sqlite' ? ['project_id','material_id','requisition_item_id'] : 'material_movement_item_fk');
        });
        ProjectCatalogBackfill::run();
        // MySQL does not allow cascading updates on columns used by material_valid_movement.
        // Restore the restrictive FK after both item and movement identities have been reassigned.
        Schema::table('material_stock_movements',fn (Blueprint $t)=>$t->foreign(['project_id','material_id','requisition_item_id'],'material_movement_item_fk')->references(['project_id','material_id','id'])->on('material_requisition_items')->restrictOnDelete());
        Schema::table('project_material_stocks',fn (Blueprint $t)=>$t->foreign(['project_id','material_id'],'material_stock_catalog_project_fk')->references(['project_id','id'])->on('materials')->restrictOnDelete());
        Schema::table('material_requisition_items',fn (Blueprint $t)=>$t->foreign(['project_id','material_id'],'material_item_catalog_project_fk')->references(['project_id','id'])->on('materials')->restrictOnDelete());
        $permission=DB::table('permissions')->where('code','materials.catalog')->value('id');
        if($permission)foreach(DB::table('roles')->where('code','subscription_project_admin')->pluck('id') as $role)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$role,'permission_id'=>$permission]);
    }

    public function down(): void
    {
        throw new RuntimeException('Project-owned catalogs cannot be merged back into a shared catalog safely. Restore a pre-migration database backup instead.');
    }
};
