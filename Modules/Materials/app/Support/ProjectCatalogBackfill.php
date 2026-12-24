<?php

namespace Modules\Materials\Support;

use Illuminate\Support\Facades\DB;

class ProjectCatalogBackfill
{
    public static function run(): void
    {
        DB::transaction(function () {
            $projects=DB::table('projects')->orderBy('id')->pluck('id')->all();
            if(!$projects) return;
            foreach(DB::table('materials')->whereNull('project_id')->orderBy('id')->lockForUpdate()->get() as $material) {
                $owner=DB::table('project_material_stocks')->where('material_id',$material->id)->orderBy('project_id')->value('project_id')
                    ?? DB::table('material_requisition_items')->where('material_id',$material->id)->orderBy('project_id')->value('project_id') ?? $projects[0];
                DB::table('materials')->where('id',$material->id)->update(['project_id'=>$owner]);
                foreach($projects as $project) {
                    if((int)$project===(int)$owner)continue;
                    $fields=(array)$material;unset($fields['id']);$fields['project_id']=$project;
                    $copy=DB::table('materials')->insertGetId($fields);
                    $stock=DB::table('project_material_stocks')->where('project_id',$project)->where('material_id',$material->id)->lockForUpdate()->first();
                    if($stock)DB::table('project_material_stocks')->insert(['project_id'=>$project,'material_id'=>$copy,'on_hand_qty'=>$stock->on_hand_qty,'updated_at'=>$stock->updated_at]);
                    // The migration temporarily removes the movement-to-item FK while both
                    // identities change; IDs, timestamps, quantities and actors stay intact.
                    DB::table('material_requisition_items')->where('project_id',$project)->where('material_id',$material->id)->update(['material_id'=>$copy]);
                    DB::table('material_stock_movements')->where('project_id',$project)->where('material_id',$material->id)->update(['material_id'=>$copy]);
                    if($stock)DB::table('project_material_stocks')->where('project_id',$project)->where('material_id',$material->id)->delete();
                }
            }
        },3);
    }
}
