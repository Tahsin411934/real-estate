<?php

namespace Modules\Materials\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Tests\TestCase;

class MaterialDrawerTest extends TestCase
{
    use RefreshDatabase;

    private function actor(?int $project = null, array $permissions = ['materials.view','materials.catalog','materials.request','materials.receive','materials.issue','materials.approve']): User
    {
        $user = User::factory()->create()->refresh();
        $role = DB::table('roles')->insertGetId(['code'=>'drawer-'.$user->id,'name'=>'Material operator','scope'=>$project ? 'project' : 'global']);
        if($project===null) $permissions[]='access.manage';
        foreach (array_merge(['admin.access'], $permissions) as $code) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table($project ? 'user_project_roles' : 'user_global_roles')->insert(['role_id'=>$role,'user_id'=>$user->id,'role_scope'=>$project ? 'project' : 'global'] + ($project ? ['project_id'=>$project] : []));
        $this->actingAs($user);
        return $user;
    }

    private function project(string $code = 'DRAWER'): int
    {
        return DB::table('projects')->insertGetId(['code'=>$code,'name'=>$code.' project','slug'=>strtolower($code)]);
    }

    private function material(string $code = 'CEM', ?int $project = null): int
    {
        return DB::table('materials')->insertGetId(['project_id'=>$project ?? DB::table('projects')->orderBy('id')->value('id'),'code'=>$code,'name'=>$code.' material','unit_code'=>'bag','is_active'=>1]);
    }

    private function draft(int $project, int $material, string $number = 'REQ-1'): int
    {
        return $this->postJson('/admin/materials/requisitions',['project_id'=>$project,'requisition_number'=>$number,
            'items'=>[['material_id'=>$material,'quantity'=>'3.125']]])->assertOk()->json('id');
    }

    public function test_catalog_ajax_edit_prefills_drawer_locks_used_unit_and_rejects_stale_version(): void
    {
        $this->actor(); $p=$this->project();
        $data=['project_id'=>$p,'code'=>'CEM','name'=>'Cement','unit_code'=>'bag','is_active'=>1];
        $this->postJson('/admin/materials/catalog',$data)->assertOk()->assertJsonPath('message','Material catalog saved.');
        $m=(int)DB::table('materials')->value('id');
        $edit=$this->getJson('/admin/materials/catalog/'.$m.'/edit')->assertOk()->assertJsonPath('unit_locked',false)->json();
        $this->patchJson('/admin/materials/catalog/'.$m,array_replace($data,['name'=>'Reviewed cement','version'=>$edit['version']]))->assertOk();
        $this->patchJson('/admin/materials/catalog/'.$m,array_replace($data,['name'=>'Stale name','version'=>$edit['version']]))->assertConflict();
        $this->postJson('/admin/materials/receipts',['project_id'=>$p,'material_id'=>$m,'quantity'=>'5.000','movement_number'=>'R-1'])->assertOk();
        $this->getJson('/admin/materials/catalog/'.$m.'/edit')->assertOk()->assertJsonPath('unit_locked',true);
        $this->get('/admin/materials/catalog')->assertOk()->assertSee('id="material-catalog-drawer"',false)->assertSee('data-material-add="catalog"',false)->assertDontSee('data-material-catalog-panel',false);
        $action=$this->getJson('/admin/materials/catalog/data?draw=1')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString('aria-controls="material-catalog-drawer"',$action);
        $this->assertStringContainsString('data-action-edit=',$action);
        $this->assertStringNotContainsString('data-edit-material=',$action);
    }

    public function test_draft_update_replaces_items_without_touching_stock_and_only_fresh_drafts_can_change(): void
    {
        $this->actor();$p=$this->project();$other=$this->project('OTHER');$a=$this->material();$b=$this->material('STEEL');
        $id=$this->draft($p,$a);
        $edit=$this->getJson('/admin/materials/requisitions/'.$id.'/edit')->assertOk()->assertJsonCount(1,'items')->json();
        $data=['project_id'=>$p,'requisition_number'=>'REQ-EDITED','notes'=>'Revised scope','version'=>$edit['version'],
            'items'=>[['material_id'=>$a,'quantity'=>'1.125'],['material_id'=>$b,'quantity'=>'2.000']]];
        $this->patchJson('/admin/materials/requisitions/'.$id,$data)->assertOk()->assertJsonPath('message','Draft requisition updated.');
        $this->assertDatabaseHas('material_requisitions',['id'=>$id,'requisition_number'=>'REQ-EDITED','status'=>'draft']);
        $this->assertDatabaseCount('material_requisition_items',2);
        $this->assertDatabaseCount('material_stock_movements',0);$this->assertDatabaseCount('project_material_stocks',0);
        $this->patchJson('/admin/materials/requisitions/'.$id,$data)->assertConflict();
        $data['version']=$this->getJson('/admin/materials/requisitions/'.$id.'/edit')->json('version');
        $this->patchJson('/admin/materials/requisitions/'.$id,array_replace($data,['project_id'=>$other]))->assertUnprocessable();
        $this->post('/admin/materials/requisitions/'.$id.'/submit')->assertRedirect();
        $this->getJson('/admin/materials/requisitions/'.$id.'/edit')->assertConflict();
        $this->patchJson('/admin/materials/requisitions/'.$id,$data)->assertConflict();
    }

    public function test_bad_draft_edit_rolls_back_and_does_not_remove_current_items(): void
    {
        $this->actor();$p=$this->project();$a=$this->material();$id=$this->draft($p,$a);
        $version=$this->getJson('/admin/materials/requisitions/'.$id.'/edit')->json('version');
        $data=['project_id'=>$p,'requisition_number'=>'CHANGED','version'=>$version,'items'=>[['material_id'=>999999,'quantity'=>'2']]];
        $this->patchJson('/admin/materials/requisitions/'.$id,$data)->assertUnprocessable();
        $this->assertDatabaseHas('material_requisitions',['id'=>$id,'requisition_number'=>'REQ-1']);
        $this->assertDatabaseHas('material_requisition_items',['requisition_id'=>$id,'material_id'=>$a,'requested_qty'=>'3.125']);
        $data['items']=[['material_id'=>$a,'quantity'=>'0']];
        $this->patchJson('/admin/materials/requisitions/'.$id,$data)->assertUnprocessable();
        $this->assertDatabaseCount('material_requisition_items',1);
    }

    public function test_edit_endpoints_and_row_actions_enforce_request_and_catalog_permissions(): void
    {
        $this->actor();$a=$this->project();$b=$this->project('OTHER');$m=$this->material('CEM',$b);$id=$this->draft($b,$m);
        $this->post('/logout');
        $this->getJson('/admin/materials/catalog/'.$m.'/edit')->assertUnauthorized();
        $this->actor($a,['materials.view','materials.request']);
        $this->getJson('/admin/materials/requisitions/'.$id.'/edit')->assertForbidden();
        $this->getJson('/admin/materials/catalog/'.$m.'/edit')->assertForbidden();
        $this->actor($b,['materials.view']);
        $this->getJson('/admin/materials/requisitions/'.$id.'/edit')->assertForbidden();
        $action=$this->getJson('/admin/materials/requisitions/data?draw=1')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString('fa-eye',$action);
        $this->assertStringNotContainsString('data-action-edit=',$action);
        $this->get('/admin/materials/requisitions')->assertOk()->assertDontSee('id="material-requisition-drawer"',false);
    }

    public function test_issue_options_refresh_remaining_amount_and_stay_in_project_and_requisition_scope(): void
    {
        $this->actor();$a=$this->project();$b=$this->project('OTHER');$m=$this->material();
        $one=$this->draft($a,$m,'ONE');$two=$this->draft($a,$m,'TWO');$other=$this->draft($b,$this->material('CEM',$b),'OTHER');
        foreach ([$one,$two,$other] as $id) {
            $this->post('/admin/materials/requisitions/'.$id.'/submit')->assertRedirect();
            $this->post('/admin/materials/requisitions/'.$id.'/approve')->assertRedirect();
        }
        $url='/admin/materials/issues/options?project='.$a.'&requisition='.$one;
        $this->getJson($url)->assertOk()->assertJsonCount(1,'items')->assertSee('3.125');
        $item=DB::table('material_requisition_items')->where('requisition_id',$one)->value('id');
        $this->postJson('/admin/materials/receipts',['project_id'=>$a,'material_id'=>$m,'quantity'=>'5','movement_number'=>'R'])->assertOk();
        $this->postJson('/admin/materials/issues',['requisition_item_id'=>$item,'quantity'=>'1.125','movement_number'=>'I'])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(1,'items')->assertSee('2.000')->assertDontSee('3.125');
        $this->get('/admin/materials/transactions')->assertOk()->assertSee('id="material-receipt-drawer"',false)->assertSee('id="material-issue-drawer"',false);
        $this->actor($a,['materials.view','materials.issue']);
        $this->getJson('/admin/materials/issues/options?project='.$b)->assertForbidden();
        $this->getJson('/admin/materials/issues/options?requisition='.$other)->assertOk()->assertJsonCount(0,'items');
    }
}
