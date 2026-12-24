<?php

namespace Modules\Materials\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AccessControl\Models\User;
use Modules\Materials\Support\ProjectCatalogBackfill;
use Tests\TestCase;

class ProjectCatalogMigrationTest extends TestCase
{
    public function test_shared_legacy_materials_split_without_losing_stock_or_history(): void
    {
        $database=(string)config('database.connections.'.config('database.default').'.database');
        $this->assertTrue(app()->environment('testing') && ($database===':memory:' || str_ends_with($database,'_test')),'This destructive schema test requires an isolated test database.');
        Artisan::call('migrate:fresh',['--force'=>true]);
        $actor=User::factory()->create();
        $a=DB::table('projects')->insertGetId(['code'=>'OLD-A','name'=>'Legacy A','slug'=>'old-a']);
        $b=DB::table('projects')->insertGetId(['code'=>'OLD-B','name'=>'Legacy B','slug'=>'old-b']);
        // Reproduce the pre-ownership schema and a material shared by both stores.
        Schema::table('project_material_stocks',fn (Blueprint $t)=>$t->dropForeign(DB::getDriverName()==='sqlite' ? ['project_id','material_id'] : 'material_stock_catalog_project_fk'));
        Schema::table('material_requisition_items',fn (Blueprint $t)=>$t->dropForeign(DB::getDriverName()==='sqlite' ? ['project_id','material_id'] : 'material_item_catalog_project_fk'));
        Schema::table('material_stock_movements',fn (Blueprint $t)=>$t->dropForeign(DB::getDriverName()==='sqlite' ? ['project_id','material_id','requisition_item_id'] : 'material_movement_item_fk'));
        $material=DB::table('materials')->insertGetId(['code'=>'LEGACY-CEM','name'=>'Legacy cement','unit_code'=>'bag','created_at'=>'2026-01-01 00:00:00']);
        foreach([[$a,'8.000'],[$b,'5.000']] as [$project,$quantity])DB::table('project_material_stocks')->insert(['project_id'=>$project,'material_id'=>$material,'on_hand_qty'=>$quantity,'updated_at'=>'2026-01-02 10:00:00']);
        $request=DB::table('material_requisitions')->insertGetId(['project_id'=>$b,'requisition_number'=>'OLD-REQ','status'=>'partially_issued']);
        $item=DB::table('material_requisition_items')->insertGetId(['project_id'=>$b,'requisition_id'=>$request,'material_id'=>$material,'requested_qty'=>'5.000','issued_qty'=>'1.000']);
        foreach([[$a,'A-RCV','receipt','8.000',null],[$b,'B-RCV','receipt','6.000',null],[$b,'B-ISS','issue','1.000',$item]] as [$project,$number,$type,$quantity,$itemId])DB::table('material_stock_movements')->insert(['project_id'=>$project,'material_id'=>$material,'movement_number'=>$number,'type'=>$type,'quantity'=>$quantity,'requisition_item_id'=>$itemId,'recorded_by_user_id'=>$actor->id,'recorded_at'=>'2026-01-02 10:00:00']);
        $before=DB::table('material_stock_movements')->orderBy('id')->get()->map(fn ($r)=>collect((array)$r)->except('material_id')->all())->all();
        ProjectCatalogBackfill::run();ProjectCatalogBackfill::run();
        $this->assertDatabaseCount('materials',2);$this->assertDatabaseCount('project_material_stocks',2);$this->assertDatabaseCount('material_stock_movements',3);$this->assertDatabaseCount('material_requisition_items',1);
        $copy=DB::table('materials')->where('project_id',$b)->where('code','LEGACY-CEM')->value('id');
        $this->assertNotSame($material,$copy);
        $this->assertDatabaseHas('materials',['id'=>$material,'project_id'=>$a,'created_at'=>'2026-01-01 00:00:00']);
        $this->assertDatabaseHas('project_material_stocks',['project_id'=>$b,'material_id'=>$copy,'on_hand_qty'=>'5.000']);
        $this->assertDatabaseHas('material_requisition_items',['id'=>$item,'project_id'=>$b,'material_id'=>$copy,'requested_qty'=>'5.000','issued_qty'=>'1.000']);
        $after=DB::table('material_stock_movements')->orderBy('id')->get()->map(fn ($r)=>collect((array)$r)->except('material_id')->all())->all();
        $this->assertSame($before,$after);
        $this->assertSame(0,DB::table('material_stock_movements')->where('project_id',$b)->where('material_id',$material)->count());
        Schema::table('material_stock_movements',fn (Blueprint $t)=>$t->foreign(['project_id','material_id','requisition_item_id'],'material_movement_item_fk')->references(['project_id','material_id','id'])->on('material_requisition_items')->restrictOnDelete());
        Schema::table('project_material_stocks',fn (Blueprint $t)=>$t->foreign(['project_id','material_id'],'material_stock_catalog_project_fk')->references(['project_id','id'])->on('materials')->restrictOnDelete());
        Schema::table('material_requisition_items',fn (Blueprint $t)=>$t->foreign(['project_id','material_id'],'material_item_catalog_project_fk')->references(['project_id','id'])->on('materials')->restrictOnDelete());
        Schema::enableForeignKeyConstraints();
        try {DB::table('project_material_stocks')->insert(['project_id'=>$a,'material_id'=>$copy,'on_hand_qty'=>'1.000']);$this->fail('Cross-project stock must fail at the database boundary.');}
        catch(\Illuminate\Database\QueryException){$this->assertDatabaseCount('project_material_stocks',2);}
    }
}
