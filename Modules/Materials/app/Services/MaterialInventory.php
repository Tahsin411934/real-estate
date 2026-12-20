<?php

namespace Modules\Materials\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;

class MaterialInventory
{
    public function __construct(private AdminAccess $access) {}

    public function authorize(User $actor, int $project, string $action): void
    {
        $ids = $this->access->projectIds($actor, 'materials.'.$action);
        abort_unless($ids === null || in_array($project, $ids), 403);
        abort_unless(DB::table('projects')->where('id', $project)->exists(), 404);
    }

    /** Integer thousandths keep stock arithmetic exact without floating point rounding. */
    public static function units(mixed $value): int
    {
        $value = (string) $value;
        if (!preg_match('/^\d{1,13}(?:\.\d{1,3})?$/D', $value)) {
            throw ValidationException::withMessages(['quantity' => 'Enter a positive quantity with at most 3 decimal places.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    public static function decimal(int $units): string
    {
        if ($units < 0 || $units > 9999999999999999) {
            throw ValidationException::withMessages(['quantity' => 'Quantity exceeds the supported stock balance.']);
        }
        return intdiv($units, 1000).'.'.str_pad((string) ($units % 1000), 3, '0', STR_PAD_LEFT);
    }

    private function positive(mixed $value): int
    {
        $units = self::units($value);
        if (!$units) throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
        return $units;
    }

    public function createRequisition(array $data, User $actor): int
    {
        $project = (int) $data['project_id'];
        $this->authorize($actor, $project, 'view');
        $this->authorize($actor, $project, 'request');
        return DB::transaction(function () use ($data, $actor, $project) {
            $id = DB::table('material_requisitions')->insertGetId([
                'project_id' => $project, 'requisition_number' => $data['requisition_number'],
                'status' => 'draft', 'needed_on' => $data['needed_on'] ?? null, 'notes' => $data['notes'] ?? null,
                'requested_by_user_id' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $items = collect($data['items'])->sortBy('material_id');
            if ($items->isEmpty() || $items->pluck('material_id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['items' => 'Add at least one material and select each material only once.']);
            }
            foreach ($items as $item) {
                $this->activeMaterial((int) $item['material_id'],$project);
                DB::table('material_requisition_items')->insert([
                    'project_id' => $project, 'requisition_id' => $id, 'material_id' => $item['material_id'],
                    'requested_qty' => self::decimal($this->positive($item['quantity'])), 'issued_qty' => '0.000',
                ]);
            }
            return $id;
        }, 3);
    }

    public function transition(int $id, string $action, ?string $note, User $actor): void
    {
        DB::transaction(function () use ($id, $action, $note, $actor) {
            $row = DB::table('material_requisitions')->where('id', $id)->lockForUpdate()->first();
            abort_unless($row, 404);
            $this->authorize($actor, (int) $row->project_id, 'view');
            $this->authorize($actor, (int) $row->project_id, $action === 'submit' ? 'request' : 'approve');
            $expected = $action === 'submit' ? 'draft' : 'submitted';
            abort_unless($row->status === $expected, 409, 'This requisition has changed. Refresh to see its current status.');
            if ($action === 'reject' && !trim((string) $note)) {
                throw ValidationException::withMessages(['decision_note' => 'Explain why this requisition is being rejected.']);
            }
            $changes = ['status' => ['submit' => 'submitted', 'approve' => 'approved', 'reject' => 'rejected'][$action], 'updated_at' => now()];
            if ($action === 'submit') $changes['submitted_at'] = now();
            else $changes += ['decided_by_user_id' => $actor->id, 'decided_at' => now(), 'decision_note' => $note];
            DB::table('material_requisitions')->where('id', $id)->update($changes);
        }, 3);
    }

    public function requisitionVersion(object $header): string
    {
        $items = DB::table('material_requisition_items')->where('requisition_id', $header->id)->orderBy('id')->get();
        return hash('sha256', json_encode([$header, $items], JSON_THROW_ON_ERROR));
    }

    public function updateDraft(int $id, array $data, User $actor): void
    {
        DB::transaction(function () use ($id, $data, $actor) {
            $header = DB::table('material_requisitions')->where('id', $id)->lockForUpdate()->first();
            abort_unless($header, 404);
            $this->authorize($actor, (int) $header->project_id, 'view');
            $this->authorize($actor, (int) $header->project_id, 'request');
            abort_unless($header->status === 'draft', 409, 'Only draft requisitions can be edited.');
            abort_unless((int) $data['project_id'] === (int) $header->project_id, 422, 'A requisition cannot be moved to another project.');
            abort_unless(hash_equals($this->requisitionVersion($header), $data['version']), 409, 'This draft has changed. Close and reopen the drawer before saving.');
            $current = DB::table('material_requisition_items')->where('requisition_id', $id)->lockForUpdate()->get();
            abort_if($current->contains(fn ($item) => self::units($item->issued_qty) > 0)
                || DB::table('material_stock_movements')->whereIn('requisition_item_id', $current->pluck('id'))->exists(), 409, 'Issued requisition items cannot be edited.');
            $items = collect($data['items'])->sortBy('material_id');
            if ($items->isEmpty() || $items->pluck('material_id')->duplicates()->isNotEmpty()) throw ValidationException::withMessages(['items' => 'Choose each material only once.']);
            foreach ($items as $item) {
                $this->activeMaterial((int) $item['material_id'],(int)$header->project_id);
                $this->positive($item['quantity']);
            }
            DB::table('material_requisitions')->where('id', $id)->update(['requisition_number' => $data['requisition_number'],
                'needed_on' => $data['needed_on'] ?? null, 'notes' => $data['notes'] ?? null, 'updated_at' => now()]);
            DB::table('material_requisition_items')->where('requisition_id', $id)->delete();
            foreach ($items as $item) DB::table('material_requisition_items')->insert(['project_id' => $header->project_id,
                'requisition_id' => $id, 'material_id' => $item['material_id'], 'requested_qty' => self::decimal($this->positive($item['quantity'])), 'issued_qty' => '0.000']);
        }, 3);
    }

    public function receive(array $data, User $actor): void
    {
        $project = (int) $data['project_id'];
        $material = (int) $data['material_id'];
        $this->authorize($actor, $project, 'view');
        $this->authorize($actor, $project, 'receive');
        $quantity = $this->positive($data['quantity']);
        DB::transaction(function () use ($data, $actor, $project, $material, $quantity) {
            $this->activeMaterial($material,$project);
            DB::table('project_material_stocks')->insertOrIgnore(['project_id' => $project, 'material_id' => $material, 'on_hand_qty' => '0.000', 'updated_at' => now()]);
            $stock = DB::table('project_material_stocks')->where('project_id', $project)->where('material_id', $material)->lockForUpdate()->first();
            $balance = self::decimal(self::units($stock->on_hand_qty) + $quantity);
            $this->movement($data, $actor, $project, $material, $quantity, 'receipt');
            DB::table('project_material_stocks')->where('project_id', $project)->where('material_id', $material)->update(['on_hand_qty' => $balance, 'updated_at' => now()]);
        }, 3);
    }

    public function issue(array $data, User $actor): void
    {
        $quantity = $this->positive($data['quantity']);
        DB::transaction(function () use ($data, $actor, $quantity) {
            // Lock the header first, then its item, then stock. All issues use this order.
            $itemRef = DB::table('material_requisition_items')->where('id', $data['requisition_item_id'])->first();
            abort_unless($itemRef, 404);
            $this->authorize($actor, (int) $itemRef->project_id, 'view');
            $this->authorize($actor, (int) $itemRef->project_id, 'issue');
            $header = DB::table('material_requisitions')->where('id', $itemRef->requisition_id)->lockForUpdate()->first();
            abort_unless(in_array($header->status, ['approved', 'partially_issued']), 409, 'Only approved requisitions with an outstanding balance can be issued.');
            $item = DB::table('material_requisition_items')->where('id', $itemRef->id)->lockForUpdate()->first();
            $stockQuery = DB::table('project_material_stocks')->where('project_id', $item->project_id)->where('material_id', $item->material_id);
            $stock = (clone $stockQuery)->lockForUpdate()->first();
            if ($quantity > self::units($item->requested_qty) - self::units($item->issued_qty)) {
                throw ValidationException::withMessages(['quantity' => 'Quantity exceeds the remaining approved amount.']);
            }
            if (!$stock || $quantity > self::units($stock->on_hand_qty)) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient project stock. Record a receipt before issuing this quantity.']);
            }
            $this->movement($data, $actor, (int) $item->project_id, (int) $item->material_id, $quantity, 'issue', (int) $item->id);
            $stockQuery->update(['on_hand_qty' => self::decimal(self::units($stock->on_hand_qty) - $quantity), 'updated_at' => now()]);
            DB::table('material_requisition_items')->where('id', $item->id)->update(['issued_qty' => self::decimal(self::units($item->issued_qty) + $quantity)]);
            $remaining = DB::table('material_requisition_items')->where('requisition_id', $header->id)->whereColumn('issued_qty', '<', 'requested_qty')->exists();
            DB::table('material_requisitions')->where('id', $header->id)->update(['status' => $remaining ? 'partially_issued' : 'issued', 'updated_at' => now()]);
        }, 3);
    }

    private function activeMaterial(int $id, int $project): void
    {
        $material = DB::table('materials')->where('id', $id)->where('project_id',$project)->lockForUpdate()->first();
        if (!$material || !$material->is_active) throw ValidationException::withMessages(['material_id' => 'Choose an active material.']);
    }

    private function movement(array $data, User $actor, int $project, int $material, int $quantity, string $type, ?int $item = null): void
    {
        DB::table('material_stock_movements')->insert([
            'project_id' => $project, 'material_id' => $material, 'requisition_item_id' => $item,
            'movement_number' => $data['movement_number'], 'type' => $type, 'quantity' => self::decimal($quantity),
            'note' => $data['note'] ?? null, 'recorded_by_user_id' => $actor->id, 'recorded_at' => now(),
        ]);
    }
}
