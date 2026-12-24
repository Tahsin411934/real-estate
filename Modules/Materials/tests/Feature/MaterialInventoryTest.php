<?php

namespace Modules\Materials\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Materials\Services\MaterialInventory;
use Tests\TestCase;

class MaterialInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function project(string $code = 'MAT'): int
    {
        return DB::table('projects')->insertGetId(['code' => $code, 'name' => $code.' Project', 'slug' => strtolower($code)]);
    }

    private function actor(?int $project = null, ?array $permissions = null): User
    {
        $user = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code' => 'mat-'.$user->id, 'name' => 'Material operator', 'scope' => $project ? 'project' : 'global']);
        if($project===null) $permissions=array_values(array_unique([...($permissions ?? ['admin.access','materials.view','materials.catalog','materials.request','materials.approve','materials.receive','materials.issue']),'access.manage']));
        foreach ($permissions ?? ['admin.access', 'materials.view', 'materials.catalog', 'materials.request', 'materials.approve', 'materials.receive', 'materials.issue'] as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $permission)->value('id')]);
        }
        DB::table($project ? 'user_project_roles' : 'user_global_roles')->insert(['user_id' => $user->id, 'role_id' => $role, 'role_scope' => $project ? 'project' : 'global'] + ($project ? ['project_id' => $project] : []));
        $this->app->forgetScopedInstances();
        $this->actingAs($user);
        return $user;
    }

    private function material(string $code = 'CEM', ?int $project = null): int
    {
        return DB::table('materials')->insertGetId(['project_id'=>$project ?? DB::table('projects')->orderBy('id')->value('id'),'code' => $code, 'name' => 'Cement '.$code, 'unit_code' => 'bag', 'is_active' => true]);
    }

    private function requisition(int $project, array $items): int
    {
        $this->post('/admin/materials/requisitions', ['project_id' => $project, 'requisition_number' => 'REQ-'.DB::table('material_requisitions')->count(),
            'needed_on' => '2026-12-25', 'notes' => 'Level 2 slab', 'items' => $items])->assertSessionHasNoErrors()->assertRedirect();
        return (int) DB::table('material_requisitions')->max('id');
    }

    private function approve(int $id): void
    {
        $this->post('/admin/materials/requisitions/'.$id.'/submit')->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/admin/materials/requisitions/'.$id.'/approve')->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_complete_multi_item_partial_issue_workflow_and_immutable_history(): void
    {
        $project = $this->project(); $this->actor(); $cement = $this->material(); $steel = $this->material('STEEL');
        foreach ([$cement, $steel] as $material) $this->post('/admin/materials/receipts', ['project_id'=>$project,'material_id'=>$material,'quantity'=>'10.125','movement_number'=>'RCV-'.$material])->assertSessionHasNoErrors();
        $id = $this->requisition($project, [['material_id'=>$cement,'quantity'=>'2.125'], ['material_id'=>$steel,'quantity'=>'1.001']]);
        $this->get('/admin/materials/requisitions/'.$id)->assertOk()->assertSee('Submit for approval')->assertSee('Level 2 slab');
        $this->approve($id);
        $items = DB::table('material_requisition_items')->where('requisition_id', $id)->orderBy('material_id')->get();
        $first = $items->firstWhere('material_id', $cement); $second = $items->firstWhere('material_id', $steel);
        $this->post('/admin/materials/issues', ['requisition_item_id'=>$first->id,'quantity'=>'1.125','movement_number'=>'ISS-1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('material_requisitions', ['id'=>$id,'status'=>'partially_issued']);
        $this->post('/admin/materials/issues', ['requisition_item_id'=>$first->id,'quantity'=>'1.000','movement_number'=>'ISS-2'])->assertSessionHasNoErrors();
        $this->post('/admin/materials/issues', ['requisition_item_id'=>$second->id,'quantity'=>'1.001','movement_number'=>'ISS-3'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('material_requisitions', ['id'=>$id,'status'=>'issued']);
        $this->assertEquals('8.000', DB::table('project_material_stocks')->where('project_id',$project)->where('material_id',$cement)->value('on_hand_qty'));
        $this->assertEquals('9.124', DB::table('project_material_stocks')->where('project_id',$project)->where('material_id',$steel)->value('on_hand_qty'));
        $this->assertDatabaseCount('material_stock_movements', 5);
        $this->get('/admin/materials/requisitions/'.$id)->assertOk()->assertSee('ISS-3')->assertDontSee('Submit for approval');
        $this->deleteJson('/admin/materials/movements/1')->assertStatus(404);
    }

    public function test_issue_guards_preserve_all_balances_and_prevent_duplicate_posting(): void
    {
        $project=$this->project(); $this->actor(); $material=$this->material();
        $id=$this->requisition($project,[['material_id'=>$material,'quantity'=>'5']]);
        $item=DB::table('material_requisition_items')->value('id');
        $issue=['requisition_item_id'=>$item,'quantity'=>'1','movement_number'=>'I-1'];
        $this->postJson('/admin/materials/issues',$issue)->assertConflict();
        $this->approve($id);
        $this->postJson('/admin/materials/issues',$issue)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $receipt=['project_id'=>$project,'material_id'=>$material,'quantity'=>'2','movement_number'=>'R-1'];
        $this->post('/admin/materials/receipts',$receipt)->assertSessionHasNoErrors();
        $this->postJson('/admin/materials/receipts',$receipt)->assertUnprocessable();
        $this->postJson('/admin/materials/issues',array_replace($issue,['quantity'=>'6']))->assertUnprocessable();
        $this->postJson('/admin/materials/issues',array_replace($issue,['quantity'=>'3']))->assertUnprocessable();
        $this->post('/admin/materials/issues',$issue)->assertSessionHasNoErrors();
        $this->postJson('/admin/materials/issues',$issue)->assertUnprocessable();
        $this->assertDatabaseCount('material_stock_movements',2);
        $this->assertEquals(1, DB::table('project_material_stocks')->value('on_hand_qty'));
        $this->assertEquals(1, DB::table('material_requisition_items')->value('issued_qty'));
    }

    public function test_rejected_and_stale_transitions_are_blocked(): void
    {
        $p=$this->project(); $this->actor(); $m=$this->material();
        $id=$this->requisition($p,[['material_id'=>$m,'quantity'=>'1']]);
        $base='/admin/materials/requisitions/'.$id;
        $this->postJson($base.'/approve')->assertConflict();
        $this->post($base.'/submit')->assertRedirect();
        $this->postJson($base.'/submit')->assertConflict();
        $this->postJson($base.'/reject')->assertUnprocessable()->assertJsonValidationErrors('decision_note');
        $this->post($base.'/reject',['decision_note'=>'Revise site requirement'])->assertRedirect();
        $this->postJson($base.'/approve')->assertConflict();
        $this->assertDatabaseHas('material_requisitions',['id'=>$id,'status'=>'rejected','decision_note'=>'Revise site requirement']);
    }

    public function test_project_scope_enforced_for_lists_details_approvals_receipts_and_issues(): void
    {
        $a=$this->project(); $b=$this->project('OTHER'); $this->actor(); $m=$this->material('CEM',$b);
        $id=$this->requisition($b,[['material_id'=>$m,'quantity'=>'1']]); $this->approve($id);
        $item=DB::table('material_requisition_items')->value('id');
        $this->actor($a,['admin.access','materials.view','materials.request','materials.approve','materials.receive','materials.issue']);
        $this->getJson('/admin/materials/requisitions/data?draw=1')->assertOk()->assertJsonCount(0,'data');
        $this->get('/admin/materials/requisitions/'.$id)->assertForbidden();
        $this->postJson('/admin/materials/requisitions/'.$id.'/approve')->assertForbidden();
        $this->postJson('/admin/materials/receipts',['project_id'=>$b,'material_id'=>$m,'quantity'=>'1','movement_number'=>'R'])->assertForbidden();
        $this->postJson('/admin/materials/issues',['requisition_item_id'=>$item,'quantity'=>'1','movement_number'=>'I'])->assertForbidden();
        $this->postJson('/admin/materials/requisitions',['project_id'=>$b,'requisition_number'=>'FORBIDDEN','items'=>[['material_id'=>$m,'quantity'=>'1']]])->assertForbidden();
        $this->getJson('/admin/materials/stock/data?project='.$b)->assertForbidden();
        $this->postJson('/admin/materials/catalog',['code'=>'NEW','name'=>'New','unit_code'=>'bag','is_active'=>1])->assertForbidden();
        $this->assertDatabaseCount('material_stock_movements',0);
    }

    public function test_transaction_project_filter_only_offers_that_projects_approved_items(): void
    {
        $a = $this->project(); $b = $this->project('OTHER'); $this->actor(); $material = $this->material();
        $first = $this->requisition($a, [['material_id' => $material, 'quantity' => '1']]);
        $otherMaterial=$this->material('CEM',$b);
        $second = $this->requisition($b, [['material_id' => $otherMaterial, 'quantity' => '2']]);
        $this->approve($first); $this->approve($second);
        $this->get('/admin/materials/transactions?project='.$a)->assertOk()->assertSee('REQ-0')->assertDontSee('REQ-1');
        $this->get('/admin/materials/transactions?project='.$b)->assertOk()->assertSee('REQ-1')->assertDontSee('REQ-0');
    }

    public function test_read_only_access_cannot_mutate_and_guests_cannot_enter(): void
    {
        $p=$this->project(); $m=$this->material();
        $this->get('/admin/materials/catalog')->assertRedirect('/login');
        $this->actor($p,['admin.access','materials.view']);
        $this->get('/admin/materials/stock')->assertOk();
        $this->get('/admin/materials/approvals')->assertForbidden();
        $this->getJson('/admin/materials/approvals/data?draw=1')->assertForbidden();
        $this->postJson('/admin/materials/receipts',['project_id'=>$p,'material_id'=>$m,'quantity'=>'1','movement_number'=>'R'])->assertForbidden();
        $this->postJson('/admin/materials/requisitions',['project_id'=>$p,'requisition_number'=>'READONLY','items'=>[['material_id'=>$m,'quantity'=>'1']]])->assertForbidden();
    }

    public function test_catalog_unit_is_locked_after_use_and_inactive_material_cannot_receive_new_stock(): void
    {
        $p=$this->project(); $this->actor();
        $data=['project_id'=>$p,'code'=>'CEM','name'=>'Cement','unit_code'=>'bag','is_active'=>1];
        $this->post('/admin/materials/catalog',$data)->assertSessionHasNoErrors();
        $m=DB::table('materials')->value('id');
        $receipt=['project_id'=>$p,'material_id'=>$m,'quantity'=>'0.001','movement_number'=>'R'];
        $this->post('/admin/materials/receipts',$receipt)->assertSessionHasNoErrors();
        $this->patchJson('/admin/materials/catalog/'.$m,array_replace($data,['unit_code'=>'kg','version'=>$this->getJson('/admin/materials/catalog/'.$m.'/edit')->json('version')]))->assertUnprocessable()->assertJsonValidationErrors('unit_code');
        $this->patch('/admin/materials/catalog/'.$m,array_replace($data,['is_active'=>0,'version'=>$this->getJson('/admin/materials/catalog/'.$m.'/edit')->json('version')]))->assertSessionHasNoErrors();
        $this->postJson('/admin/materials/receipts',array_replace($receipt,['movement_number'=>'R2']))->assertUnprocessable();
        $this->assertDatabaseCount('material_stock_movements',1);
    }

    public function test_invalid_quantities_duplicate_items_and_references_do_not_leave_partial_records(): void
    {
        $p=$this->project(); $this->actor(); $m=$this->material();
        foreach (['0','-1','1.0001','1e3','99999999999999'] as $qty) {
            $this->postJson('/admin/materials/receipts',['project_id'=>$p,'material_id'=>$m,'quantity'=>$qty,'movement_number'=>'R'])->assertUnprocessable();
        }
        $payload=['project_id'=>$p,'requisition_number'=>'REQ','items'=>[['material_id'=>$m,'quantity'=>'1'],['material_id'=>$m,'quantity'=>'2']]];
        $this->postJson('/admin/materials/requisitions',$payload)->assertUnprocessable();
        $this->assertDatabaseCount('material_requisitions',0);
        $payload['items']=[['material_id'=>$m,'quantity'=>'1'],['material_id'=>999999,'quantity'=>'2']];
        $this->postJson('/admin/materials/requisitions',$payload)->assertUnprocessable();
        $this->assertDatabaseCount('material_requisitions',0);
        $payload['items']=[['material_id'=>$m,'quantity'=>'1']];
        $this->post('/admin/materials/requisitions',$payload)->assertSessionHasNoErrors();
        $this->postJson('/admin/materials/requisitions',$payload)->assertUnprocessable();
        $this->assertDatabaseCount('material_requisition_items',1);
    }

    public function test_all_module_pages_use_shared_tables_and_escape_untrusted_content(): void
    {
        $p=$this->project(); $this->actor(); $m=$this->material();
        DB::table('materials')->where('id',$m)->update(['name'=>'<script>alert(1)</script>']);
        $this->requisition($p,[['material_id'=>$m,'quantity'=>'1']]);
        $this->post('/admin/materials/receipts',['project_id'=>$p,'material_id'=>$m,'quantity'=>'1','movement_number'=>'R'])->assertSessionHasNoErrors();
        foreach (['catalog','stock','requisitions','approvals','transactions','movements'] as $kind) {
            $this->get('/admin/materials/'.$kind)->assertOk()->assertSee('data-admin-table',false);
            $response=$this->getJson('/admin/materials/'.$kind.'/data?draw=1');
            $response->assertOk()->assertDontSee('<script>',false);
        }
        $this->assertSame('0.300',MaterialInventory::decimal(MaterialInventory::units('0.100') + MaterialInventory::units('0.200')));
    }
}
