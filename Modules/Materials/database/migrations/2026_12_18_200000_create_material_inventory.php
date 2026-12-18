<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $t) {
            $t->id(); $t->string('code', 40)->unique(); $t->string('name', 160);
            $t->string('unit_code', 20); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('project_material_stocks', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('material_id')->constrained()->restrictOnDelete();
            $t->decimal('on_hand_qty', 16, 3)->default(0); $t->timestamp('updated_at')->nullable();
            $t->primary(['project_id', 'material_id']);
        });
        Schema::create('material_requisitions', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->string('requisition_number', 40); $t->string('status', 24)->default('draft');
            $t->date('needed_on')->nullable(); $t->string('notes', 500)->nullable();
            $t->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable(); $t->string('decision_note', 255)->nullable(); $t->timestamps();
            $t->unique(['project_id', 'requisition_number']); $t->unique(['project_id', 'id']);
            $t->index(['project_id', 'status', 'created_at']);
        });
        Schema::create('material_requisition_items', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('project_id'); $t->unsignedBigInteger('requisition_id');
            $t->foreignId('material_id')->constrained()->restrictOnDelete();
            $t->decimal('requested_qty', 16, 3); $t->decimal('issued_qty', 16, 3)->default(0);
            $t->unique(['requisition_id', 'material_id']); $t->unique(['project_id', 'material_id', 'id'], 'material_items_stock_reference');
            $t->foreign(['project_id', 'requisition_id'])->references(['project_id', 'id'])->on('material_requisitions')->restrictOnDelete();
        });
        Schema::create('material_stock_movements', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('project_id'); $t->unsignedBigInteger('material_id');
            $t->unsignedBigInteger('requisition_item_id')->nullable();
            $t->string('movement_number', 48); $t->string('type', 12); $t->decimal('quantity', 16, 3);
            $t->string('note', 255)->nullable(); $t->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('recorded_at')->useCurrent();
            $t->unique(['project_id', 'movement_number']); $t->index(['project_id', 'recorded_at']);
            $t->foreign(['project_id', 'material_id'])->references(['project_id', 'material_id'])->on('project_material_stocks')->restrictOnDelete();
            $t->foreign(['project_id', 'material_id', 'requisition_item_id'], 'material_movement_item_fk')
                ->references(['project_id', 'material_id', 'id'])->on('material_requisition_items')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE project_material_stocks ADD CONSTRAINT material_stock_positive CHECK (on_hand_qty >= 0)');
            DB::statement('ALTER TABLE material_requisition_items ADD CONSTRAINT material_item_quantities CHECK (requested_qty > 0 AND issued_qty BETWEEN 0 AND requested_qty)');
            DB::statement("ALTER TABLE material_requisitions ADD CONSTRAINT material_valid_status CHECK (status IN ('draft','submitted','approved','rejected','partially_issued','issued'))");
            DB::statement("ALTER TABLE material_stock_movements ADD CONSTRAINT material_valid_movement CHECK (quantity > 0 AND ((type = 'receipt' AND requisition_item_id IS NULL) OR (type = 'issue' AND requisition_item_id IS NOT NULL)))");
        }
        foreach (['view', 'catalog', 'request', 'approve', 'receive', 'issue'] as $action) {
            $code = 'materials.'.$action;
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'name' => 'Materials '.ucfirst($action)]);
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            // Existing global access managers retain access to this new domain.
            $roles = DB::table('roles')->where('scope', 'global')->whereExists(fn ($q) => $q->selectRaw('1')->from('role_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')->whereColumn('rp.role_id', 'roles.id')->where('p.code', 'access.manage'))->pluck('id');
            foreach ($roles as $role) DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
        }
    }

    public function down(): void
    {
        foreach (['material_stock_movements', 'material_requisition_items', 'material_requisitions', 'project_material_stocks', 'materials'] as $table) Schema::dropIfExists($table);
        $ids = DB::table('permissions')->where('code', 'like', 'materials.%')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
