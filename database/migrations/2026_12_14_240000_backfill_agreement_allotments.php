<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\CarbonImmutable;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('property_sales as sale')->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->where('property.type', 'flat')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('unit_allotments')->whereColumn('sale_id', 'sale.id'))
            ->select('sale.id')->orderBy('sale.id')->chunkById(200, function ($sales) {
                foreach ($sales as $reference) {
                    DB::transaction(function () use ($reference) {
                        $sale = DB::table('property_sales')->where('id', $reference->id)->lockForUpdate()->first();
                        if (!$sale || DB::table('unit_allotments')->where('sale_id', $sale->id)->exists()) return;
                        $id = DB::table('unit_allotments')->insertGetId([
                            'sale_id' => $sale->id, 'allotment_number' => 'ALT-'.Str::upper((string) Str::ulid()),
                            'allotted_on' => CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString(),
                            'recorded_by_user_id' => $sale->recorded_by_user_id, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        DB::table('activity_logs')->insert([
                            'actor_user_id' => $sale->recorded_by_user_id, 'project_id' => $sale->project_id,
                            'action' => 'allotments.backfilled', 'subject_type' => 'unit_allotments', 'subject_id' => $id,
                        ]);
                    }, 3);
                }
            }, 'sale.id', 'id');
    }

    public function down(): void {}
};
