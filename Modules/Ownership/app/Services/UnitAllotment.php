<?php

namespace Modules\Ownership\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UnitAllotment
{
    /** Caller must hold the agreement lock or be creating it in the same transaction. */
    public function ensure(object $sale, string $propertyType): ?int
    {
        if ($propertyType !== 'flat') return null;
        $existing = DB::table('unit_allotments')->where('sale_id', $sale->id)->first();
        if ($existing) return $existing->id;
        $id = DB::table('unit_allotments')->insertGetId([
            'sale_id' => $sale->id,
            'allotment_number' => 'ALT-'.Str::upper((string) Str::ulid()),
            'allotted_on' => CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString(),
            'recorded_by_user_id' => $sale->recorded_by_user_id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('activity_logs')->insert([
            'actor_user_id' => $sale->recorded_by_user_id, 'project_id' => $sale->project_id,
            'action' => 'allotments.automatically_created', 'subject_type' => 'unit_allotments', 'subject_id' => $id,
        ]);
        return $id;
    }
}
