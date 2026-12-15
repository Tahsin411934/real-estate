<?php

namespace Modules\Projects\Database\Seeders;

use Illuminate\Support\Facades\DB;

class DemoInventorySeeder extends ProjectsDatabaseSeeder
{
    public function run(): void
    {
        parent::run();

        foreach ([
            ['LAKE', 'Lake View Residency', 'active', 'Uttara', 'Dhaka', 'urban-oasis-exterior'],
            ['GREEN', 'GreenVille Heights', 'upcoming', 'Mirpur', 'Dhaka', 'shobuj-terraces-exterior'],
            ['GARDEN', 'BuildSelf Garden', 'completed', 'Mohammadpur', 'Dhaka', 'urban-oasis-courtyard'],
            ['RIVER', 'Riverside Enclave', 'active', 'Bashundhara', 'Dhaka', 'shobuj-terraces-rooftop'],
            ['CITY', 'Cityscape Towers', 'upcoming', 'Pallabi', 'Dhaka', 'urban-oasis-exterior'],
        ] as [$code, $name, $status, $address, $district, $image]) {
            $this->addProject([
                'code' => 'DEMO-'.$code,
                'slug' => 'demo-'.strtolower($code),
                'name' => $name,
                'status' => $status,
                'address' => $address,
                'district' => $district,
                'description' => 'A demonstration cooperative development with residential apartments and shared outdoor spaces.',
            ], [$image => $name.' architectural concept']);
        }

        $codes = ['DEMO-OASIS', 'DEMO-SHOBUJ', 'DEMO-LAKE', 'DEMO-GREEN', 'DEMO-GARDEN', 'DEMO-RIVER', 'DEMO-CITY'];
        foreach (DB::table('projects')->whereIn('code', $codes)->orderBy('id')->get() as $index => $project) {
            DB::transaction(function () use ($project, $index) {
                $building = $this->insertOnce('buildings', ['project_id' => $project->id, 'code' => 'DEMO-A'], [
                    'name' => 'Demo Building A',
                ]);
                foreach (range(1, 3 + ($index % 3)) as $level) {
                    $floor = $this->insertOnce('building_floors', ['building_id' => $building, 'level' => $level], [
                        'project_id' => $project->id, 'label' => 'Floor '.$level,
                    ]);
                    foreach (range(1, 4) as $unit) {
                        $property = $this->insertOnce('properties', [
                            'project_id' => $project->id, 'code' => 'DEMO-A-'.$level.str_pad($unit, 2, '0', STR_PAD_LEFT),
                        ], [
                            'building_floor_id' => $floor, 'type' => 'flat',
                            'area_sqft' => $unit % 2 ? 1450 : 1850,
                            'bedrooms' => $unit % 2 ? 3 : 4, 'bathrooms' => 3,
                            'asking_price' => $unit % 2 ? 9500000 : 12500000,
                            'status' => 'available', 'status_change_reason' => 'Demo inventory',
                        ]);
                        $this->initialHistory($property);
                    }
                }
                $plot = $this->insertOnce('properties', ['project_id' => $project->id, 'code' => 'DEMO-PLOT-01'], [
                    'type' => 'land', 'area_sqft' => 7200 + $index * 720,
                    'asking_price' => 25000000, 'status' => 'available',
                    'status_change_reason' => 'Demo inventory',
                ]);
                $this->initialHistory($plot);
            }, 3);
        }
    }

    private function insertOnce(string $table, array $key, array $data): int
    {
        return DB::table($table)->where($key)->value('id')
            ?? DB::table($table)->insertGetId($key + $data + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function initialHistory(int $property): void
    {
        if (! DB::table('property_status_histories')->where('property_id', $property)->exists()) {
            DB::table('property_status_histories')->insert([
                'property_id' => $property, 'from_status' => null, 'to_status' => 'available', 'reason' => 'Demo inventory',
            ]);
        }
    }
}
