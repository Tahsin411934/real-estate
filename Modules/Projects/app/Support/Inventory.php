<?php

namespace Modules\Projects\Support;

class Inventory
{
    public static function definition(string $kind): array
    {
        return match ($kind) {
            'buildings' => ['table' => 'buildings', 'title' => 'Buildings', 'fields' => ['project_id', 'code', 'name']],
            'floors' => ['table' => 'building_floors', 'title' => 'Floors & Units', 'fields' => ['project_id', 'building_id', 'level', 'label']],
            'properties' => ['table' => 'properties', 'title' => 'Properties', 'fields' => ['project_id', 'type', 'building_floor_id', 'code', 'area_sqft', 'bedrooms', 'bathrooms', 'asking_price', 'price_per_sqft']],
            'availability' => ['table' => 'properties', 'title' => 'Property Availability', 'fields' => []],
            'history' => ['table' => 'property_status_histories', 'title' => 'Property Status History', 'fields' => []],
            default => abort(404),
        };
    }
}
