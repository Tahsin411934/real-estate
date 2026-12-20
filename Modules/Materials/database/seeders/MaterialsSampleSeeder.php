<?php

namespace Modules\Materials\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Materials\Services\MaterialInventory;

class MaterialsSampleSeeder extends Seeder
{
    private const CATALOG = [
        'CEM-OPC' => ['OPC Cement (Sample)', 'bag', '800.000'],
        'STEEL-60' => ['Grade 60 Reinforcement Steel (Sample)', 'kg', '12000.000'],
        'SAND-C' => ['Coarse Construction Sand (Sample)', 'cft', '2000.000'],
        'AGG-20' => ['20 mm Stone Aggregate (Sample)', 'cft', '1500.000'],
        'BRICK-A' => ['First Class Clay Bricks (Sample)', 'pcs', '20000.000'],
        'BLOCK-4' => ['Concrete Partition Blocks (Sample)', 'pcs', '2500.000'],
        'PVC-110' => ['110 mm PVC Drainage Pipe (Sample)', 'm', '300.000'],
        'PRIMER' => ['Exterior Wall Primer (Sample)', 'litre', '400.000'],
    ];

    public function run(): void
    {
        $access = app(AdminAccess::class);
        $permissions = ['view', 'request', 'approve', 'receive', 'issue'];
        $actor = User::query()->where('account_active', true)->orderBy('id')->get()->first(function (User $user) use ($access, $permissions) {
            if (!in_array($user->member_portal_status, [null, 'active'], true) || !$access->hasGlobal($user, 'materials.catalog')) return false;
            foreach ($permissions as $permission) if ($access->projectIds($user, 'materials.'.$permission) !== null) return false;
            return true;
        });
        if (!$actor) throw ValidationException::withMessages(['actor' => 'An active administrator with full material permissions is required.']);
        $projects = $access->visibleProjects($actor)->where('status', 'active')->whereNotNull('published_at')->orderBy('id')->limit(2)->pluck('id')->all();
        if (!$projects) $projects = $access->visibleProjects($actor)->where('status', 'active')->orderBy('id')->limit(2)->pluck('id')->all();
        $summary = $this->seedFor($actor, $projects);
        $this->command?->table(['Sample records added', 'Count'], collect($summary)->map(fn ($value, $key) => [$key, $value])->values()->all());
        $this->command?->info('Sample materials are labelled separately. Existing records were preserved. Re-running this seeder does not repeat receipts or issues.');
    }

    public function seedFor(User $actor, array $projectIds): array
    {
        $access = app(AdminAccess::class);
        abort_unless($actor->account_active && in_array($actor->member_portal_status, [null, 'active'], true) && $access->hasGlobal($actor, 'materials.catalog'), 403);
        $projects = array_values(array_unique(array_map('intval', $projectIds)));
        if (!$projects) throw ValidationException::withMessages(['projects' => 'Choose at least one project for the sample records.']);
        $inventory = app(MaterialInventory::class);
        foreach ($projects as $project) foreach (['view', 'request', 'approve', 'receive', 'issue'] as $permission) $inventory->authorize($actor, $project, $permission);

        return DB::transaction(function () use ($projects, $actor, $inventory) {
            // Serialize repeat runs for the same projects before checking sample references.
            DB::table('projects')->whereIn('id', $projects)->orderBy('id')->lockForUpdate()->get();
            $counts = ['materials' => 0, 'receipts' => 0, 'requisitions' => 0, 'issues' => 0];
            foreach ($projects as $project) {
              $materials = [];
              foreach (self::CATALOG as $key => [$name, $unit, $quantity]) {
                $code = 'SAMPLE-'.$key;
                $counts['materials'] += DB::table('materials')->insertOrIgnore(['project_id'=>$project,'code' => $code, 'name' => $name, 'unit_code' => $unit, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('materials')->where('project_id',$project)->where('code', $code)->lockForUpdate()->first();
                if ($row->name !== $name || $row->unit_code !== $unit || !$row->is_active) throw ValidationException::withMessages(['materials' => 'An existing sample catalog entry was changed. Review it before re-running the seeder.']);
                $materials[$key] = (int) $row->id;
              }
                foreach (self::CATALOG as $key => [$name, $unit, $quantity]) {
                    $reference = 'SMP-RCV-'.$key;
                    if (DB::table('material_stock_movements')->where('project_id', $project)->where('movement_number', $reference)->exists()) continue;
                    $inventory->receive(['project_id' => $project, 'material_id' => $materials[$key], 'quantity' => $quantity,
                        'movement_number' => $reference, 'note' => 'Sample opening receipt — demonstration only, not a supplier delivery.'], $actor);
                    $counts['receipts']++;
                }
                $scenarios = [
                    ['DRAFT', 'draft', 14, 'Partition and finishing work planning', ['BLOCK-4' => '250.000', 'PRIMER' => '40.000']],
                    ['SUBMIT', 'submitted', 7, 'Reinforcement and sand request for slab preparation', ['STEEL-60' => '1500.000', 'SAND-C' => '350.000']],
                    ['APPROVE', 'approved', 3, 'Cement and aggregate approved for foundation work', ['CEM-OPC' => '100.000', 'AGG-20' => '120.000']],
                    ['REJECT', 'rejected', 5, 'Masonry and drainage quantities awaiting drawing review', ['BRICK-A' => '1200.000', 'PVC-110' => '20.000']],
                    ['PARTIAL', 'partially_issued', 0, 'Materials issued in stages for floor screed work', ['CEM-OPC' => '80.000', 'SAND-C' => '120.000']],
                    ['ISSUED', 'issued', 0, 'Completed store issue for a small structural work package', ['STEEL-60' => '250.000', 'AGG-20' => '40.000']],
                ];
                foreach ($scenarios as [$key, $status, $days, $purpose, $quantities]) {
                    $reference = 'SMP-REQ-'.$key;
                    if (DB::table('material_requisitions')->where('project_id', $project)->where('requisition_number', $reference)->exists()) continue;
                    $items = [];
                    foreach ($quantities as $material => $quantity) $items[] = ['material_id' => $materials[$material], 'quantity' => $quantity];
                    $id = $inventory->createRequisition(['project_id' => $project, 'requisition_number' => $reference,
                        'needed_on' => now('Asia/Dhaka')->addDays($days)->toDateString(), 'notes' => 'Sample data — '.$purpose.'.', 'items' => $items], $actor);
                    $counts['requisitions']++;
                    if ($status === 'draft') continue;
                    $inventory->transition($id, 'submit', null, $actor);
                    if ($status === 'submitted') continue;
                    if ($status === 'rejected') {
                        $inventory->transition($id, 'reject', 'Sample decision — revise quantities after checking the approved drawing.', $actor);
                        continue;
                    }
                    $inventory->transition($id, 'approve', 'Sample approval — quantities reviewed for demonstration.', $actor);
                    if ($status === 'approved') continue;
                    $issues = $status === 'issued' ? $quantities : ['CEM-OPC' => '30.000', 'SAND-C' => '60.000'];
                    foreach ($issues as $material => $quantity) {
                        $item = DB::table('material_requisition_items')->where('requisition_id', $id)->where('material_id', $materials[$material])->value('id');
                        $inventory->issue(['requisition_item_id' => $item, 'quantity' => $quantity, 'movement_number' => 'SMP-ISS-'.$key.'-'.$material,
                            'note' => 'Sample issue — demonstration only, not an actual site delivery.'], $actor);
                        $counts['issues']++;
                    }
                }
            }
            return $counts;
        }, 3);
    }
}
