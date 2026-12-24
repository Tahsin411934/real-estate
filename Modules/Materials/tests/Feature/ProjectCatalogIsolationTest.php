<?php

namespace Modules\Materials\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Tests\TestCase;

class ProjectCatalogIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $projects=[];$actors=[];$materials=[];
        foreach(['A','B'] as $code) {
            $project=DB::table('projects')->insertGetId(['name'=>'Project '.$code,'code'=>'CAT-'.$code,'slug'=>'cat-'.strtolower($code)]);
            $actor=User::factory()->create();$role=DB::table('roles')->insertGetId(['name'=>'Catalog manager '.$code,'code'=>'catalog_'.strtolower($code),'scope'=>'project','project_id'=>$project]);
            foreach(['admin.access','projects.view','materials.view','materials.catalog','materials.receive','materials.request'] as $permission)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id')]);
            DB::table('user_project_roles')->insert(['user_id'=>$actor->id,'project_id'=>$project,'role_id'=>$role,'role_scope'=>'project']);
            $materials[]=DB::table('materials')->insertGetId(['project_id'=>$project,'code'=>'CEM','name'=>'Private cement '.$code,'unit_code'=>'bag','is_active'=>true]);
            $projects[]=$project;$actors[]=$actor;
        }
        $this->actingAs($actors[0]);return [...$projects,...$actors,...$materials];
    }

    public function test_catalog_and_material_options_only_expose_the_current_project(): void
    {
        [$a,$b,$actor,$other,$own,$foreign]=$this->fixture();
        $this->getJson('/admin/materials/catalog/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.id',$own)->assertDontSee('Private cement B');
        foreach(['catalog','transactions','requisitions'] as $page) {
            $response=$this->get('/admin/materials/'.$page)->assertOk()->assertDontSee('Private cement B')->assertDontSee('material-project-filter');
            if($page!=='catalog')$response->assertSee('Private cement A');
        }
        $this->getJson('/admin/materials/catalog/'.$foreign.'/edit')->assertNotFound();
        $this->patchJson('/admin/materials/catalog/'.$foreign,['name'=>'Forged'])->assertNotFound();
        $this->getJson('/admin/materials/catalog/data?project='.$b)->assertForbidden();
    }

    public function test_catalog_creation_is_implicit_and_codes_are_unique_within_each_project(): void
    {
        [$a,$b,$actor,$other,$own,$foreign]=$this->fixture();
        $data=['code'=>'STEEL','name'=>'Own steel','unit_code'=>'kg','is_active'=>1];
        $this->postJson('/admin/materials/catalog',$data)->assertOk();
        $this->assertDatabaseHas('materials',['project_id'=>$a,'code'=>'STEEL']);
        $this->postJson('/admin/materials/catalog',$data)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->actingAs($other)->postJson('/admin/materials/catalog',$data)->assertOk();
        $this->assertDatabaseHas('materials',['project_id'=>$b,'code'=>'STEEL']);
        $this->assertDatabaseCount('materials',4);
    }

    public function test_foreign_material_ids_cannot_receive_stock_or_enter_requisitions(): void
    {
        [$a,$b,$actor,$other,$own,$foreign]=$this->fixture();
        $this->postJson('/admin/materials/receipts',['material_id'=>$foreign,'quantity'=>'1','movement_number'=>'FORGED'])->assertUnprocessable()->assertJsonValidationErrors('material_id');
        $this->postJson('/admin/materials/requisitions',['requisition_number'=>'FORGED','items'=>[['material_id'=>$foreign,'quantity'=>'1']]])->assertUnprocessable();
        $this->assertDatabaseCount('project_material_stocks',0);$this->assertDatabaseCount('material_requisitions',0);$this->assertDatabaseCount('material_stock_movements',0);
        $this->postJson('/admin/materials/receipts',['material_id'=>$own,'quantity'=>'1','movement_number'=>'OWN'])->assertOk();
        $this->assertDatabaseHas('project_material_stocks',['project_id'=>$a,'material_id'=>$own,'on_hand_qty'=>'1.000']);
    }

    public function test_updating_one_catalog_does_not_change_another_projects_same_code(): void
    {
        [$a,$b,$actor,$other,$own,$foreign]=$this->fixture();
        $version=$this->getJson('/admin/materials/catalog/'.$own.'/edit')->assertOk()->json('version');
        $data=['code'=>'CEM','name'=>'Reviewed A cement','unit_code'=>'bag','is_active'=>0,'version'=>$version];
        $this->patchJson('/admin/materials/catalog/'.$own,$data)->assertOk();
        $this->assertDatabaseHas('materials',['id'=>$foreign,'name'=>'Private cement B','is_active'=>true]);
        $this->assertDatabaseHas('materials',['id'=>$own,'name'=>'Reviewed A cement','is_active'=>false]);
        $this->patchJson('/admin/materials/catalog/'.$own,$data)->assertConflict();
    }
}
