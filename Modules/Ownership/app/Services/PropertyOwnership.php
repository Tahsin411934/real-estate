<?php

namespace Modules\Ownership\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyOwnership
{
    public static function table(string $kind): string
    {
        return match ($kind) {
            'shares' => 'land_share_allocations',
            'allotments' => 'unit_allotments',
            default => abort(404),
        };
    }

    public static function units(string $value): int
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,4})?$/D', $value)) {
            throw ValidationException::withMessages(['quantity' => 'Enter a valid share quantity with up to four decimal places.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 10000 + (int) str_pad($fraction, 4, '0');
    }

    public static function decimal(int $units): string
    {
        return intdiv($units, 10000).'.'.str_pad((string) ($units % 10000), 4, '0', STR_PAD_LEFT);
    }

    public function version(?object $record): string
    {
        return hash('sha256', json_encode($record, JSON_THROW_ON_ERROR));
    }

    public function projectAllocated(int $project): string
    {
        return (string) DB::table('land_share_allocations as allocation')
            ->join('property_sales as sale', 'sale.id', '=', 'allocation.sale_id')
            ->where('sale.project_id', $project)->sum('allocation.quantity');
    }

    public function save(string $kind, int $saleId, int $projectId, array $data, int $actor): int
    {
        $table = self::table($kind);
        return DB::transaction(function () use ($kind, $table, $saleId, $projectId, $data, $actor) {
            // Serialize every allocation and capacity edit on the same project row.
            $project = DB::table('projects')->where('id', $projectId)->lockForUpdate()->first();
            abort_if(!$project, 404);
            $sale = DB::table('property_sales')->where('id', $saleId)->where('project_id', $projectId)->lockForUpdate()->first();
            abort_if(!$sale, 404);
            $property = DB::table('properties')->where('id', $sale->property_id)->where('project_id', $projectId)->lockForUpdate()->first();
            abort_unless($property && $property->status === 'sold', 409, 'The agreement property must be sold before recording ownership.');
            $existing = DB::table($table)->where('sale_id', $saleId)->lockForUpdate()->first();
            if ($kind === 'allotments') {
                abort_unless($property->type === 'flat', 422, 'Unit allotments are available for flats only.');
                abort_unless($existing, 409, 'Allotments are created automatically with the agreement. Contact the administrator to reconcile this agreement.');
                abort_unless($data['allotted_on'] === $existing->allotted_on, 422, 'The automatic allotment date cannot be changed.');
            }
            abort_unless(hash_equals($this->version($existing), $data['version']), 409, 'This record has changed. Close and reopen the drawer before saving.');
            $dateKey = $kind === 'shares' ? 'allocated_on' : 'allotted_on';
            $agreementDate = CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString();
            if ($data[$dateKey] < $agreementDate) {
                throw ValidationException::withMessages([$dateKey => 'The date cannot precede the agreement date.']);
            }
            $fields = ['notes' => $data['notes'] ?? null, $dateKey => $data[$dateKey], 'updated_at' => now()];
            if ($kind === 'shares') {
                $quantity = self::units((string) $data['quantity']);
                $allocated = self::units($this->projectAllocated($projectId));
                $previous = $existing ? self::units((string) $existing->quantity) : 0;
                if (!$project->total_land_shares || $quantity <= 0
                    || $allocated - $previous + $quantity > self::units((string) $project->total_land_shares)) {
                    throw ValidationException::withMessages(['quantity' => 'Set the project total shares first. The allocation must fit the remaining project shares.']);
                }
                $fields += [
                    'quantity' => self::decimal($quantity), 'deed_number' => $data['deed_number'] ?? null,
                    'registered_on' => $data['registered_on'] ?? null,
                    'registration_office' => $data['registration_office'] ?? null,
                ];
                if ($fields['registered_on'] && $fields['registered_on'] < $data['allocated_on']) {
                    throw ValidationException::withMessages(['registered_on' => 'Registration cannot precede allocation.']);
                }
            } else {
            }
            if ($existing) {
                DB::table($table)->where('id', $existing->id)->update($fields);
                $id = $existing->id;
            } else {
                $id = DB::table($table)->insertGetId($fields + [
                    'sale_id' => $saleId, 'recorded_by_user_id' => $actor, 'created_at' => now(),
                ]);
            }
            DB::table('activity_logs')->insert([
                'actor_user_id' => $actor, 'project_id' => $projectId,
                'action' => $kind.'.'.($existing ? 'updated' : 'created'), 'subject_type' => $table,
                'subject_id' => $id, 'metadata' => json_encode(['before' => $existing, 'after' => $fields], JSON_THROW_ON_ERROR),
            ]);
            return $id;
        }, 3);
    }
}
