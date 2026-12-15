<?php

namespace Modules\Projects\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProjectsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->addProject([
            'code' => 'DEMO-OASIS',
            'name' => 'The Urban Oasis',
            'slug' => 'demo-urban-oasis',
            'address' => 'Khulshi Hills',
            'district' => 'Chattogram',
            'description' => 'A cooperative apartment development with generous balconies and landscaped courtyards. The homes sit around shared gardens with shaded paths and quiet spaces for residents.',
            'featured_rank' => 1,
        ], [
            'urban-oasis-exterior' => 'Modern apartments overlooking a landscaped drive at dusk',
            'urban-oasis-courtyard' => 'A shared garden and walking path between the apartment buildings',
        ]);

        $this->addProject([
            'code' => 'DEMO-SHOBUJ',
            'name' => 'Shobuj Terraces',
            'slug' => 'demo-shobuj-terraces',
            'address' => 'Uttara',
            'district' => 'Dhaka',
            'description' => 'A low-rise residential community with brick façades, rooftop gardens and sheltered outdoor seating.',
        ], [
            'shobuj-terraces-exterior' => 'Brick and sandstone apartment buildings on a tree-lined street',
            'shobuj-terraces-rooftop' => 'A shaded rooftop seating area overlooking a green neighborhood',
        ]);
    }

    protected function addProject(array $project, array $photos): void
    {
        if (DB::table('projects')->where('code', $project['code'])->orWhere('slug', $project['slug'])->exists()) {
            return;
        }

        $disk = Storage::disk('local');
        $createdFiles = [];

        try {
            DB::transaction(function () use ($project, $photos, $disk, &$createdFiles) {
                $id = DB::table('projects')->insertGetId($project + [
                    'status' => 'active',
                    'published_at' => now()->utc(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $position = 0;
                foreach ($photos as $name => $alt) {
                    $path = 'projects/demo/'.$project['slug'].'/'.$name.'.jpg';
                    $file = file_get_contents(__DIR__.'/images/'.$name.'.jpg');
                    if ($file === false || ! $disk->put($path, $file)) {
                        throw new RuntimeException('Unable to store the demo project image '.$name);
                    }

                    $createdFiles[] = $path;
                    DB::table('project_images')->insert([
                        'project_id' => $id,
                        'path' => $path,
                        'alt_text' => $alt,
                        'sort_order' => $position,
                        'is_cover' => $position++ === 0 ? true : null,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            $disk->delete($createdFiles);
            throw $exception;
        }
    }
}
