<?php

// Run once with: php deploy/update-project-concepts.php
// Existing gallery files are retained. Only known demo project covers are replaced.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$concepts = [
    'demo-urban-oasis' => 'Cream and stone apartment building with practical balconies',
    'demo-shobuj-terraces' => 'Brick and beige low-rise apartment building',
    'demo-lake' => 'Contemporary lakeside residential apartment building',
    'demo-green' => 'White and grey residential building on a tree-lined street',
    'demo-garden' => 'Cream and brick apartment building with a front garden',
    'demo-river' => 'Sandstone residential building in a riverside neighborhood',
    'demo-city' => 'Off-white urban apartment building with contemporary balconies',
];
$disk = Illuminate\Support\Facades\Storage::disk('local');
$backup = [];
foreach ($concepts as $slug => $description) {
    $project = Illuminate\Support\Facades\DB::table('projects')->where('slug', $slug)->first();
    if (!$project) continue;
    $cover = Illuminate\Support\Facades\DB::table('project_images')->where('project_id', $project->id)->where('is_cover', true)->first();
    $target = 'projects/concepts/'.$slug.'-v1.webp';
    if ($cover && $cover->path === $target) continue;
    if (!$cover || !str_starts_with($cover->path, 'projects/demo/')) {
        throw new RuntimeException('Unexpected cover for '.$slug.'. Review before replacing.');
    }
    $source = dirname(__DIR__).'/Modules/Projects/resources/images/concepts/'.$slug.'.webp';
    if (!is_file($source)) throw new RuntimeException('Missing concept image for '.$slug);
    $backup[] = (array) $cover;
}
if ($backup) {
    $backupPath = 'project-image-backups/covers-'.date('YmdHis').'-'.bin2hex(random_bytes(3)).'.json';
    if (!$disk->put($backupPath, json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
        throw new RuntimeException('Could not back up existing image metadata.');
    }
    Illuminate\Support\Facades\DB::transaction(function () use ($concepts, $disk, $backup) {
        foreach ($backup as $old) {
            $project = Illuminate\Support\Facades\DB::table('projects')->where('id', $old['project_id'])->first();
            $slug = $project->slug;
            $target = 'projects/concepts/'.$slug.'-v1.webp';
            if (!$disk->put($target, file_get_contents(dirname(__DIR__).'/Modules/Projects/resources/images/concepts/'.$slug.'.webp'))) {
                throw new RuntimeException('Could not store image for '.$slug);
            }
            Illuminate\Support\Facades\DB::table('project_images')->where('id', $old['id'])->update(['is_cover' => null]);
            $existing = Illuminate\Support\Facades\DB::table('project_images')->where('path', $target)->first();
            $data = ['project_id' => $old['project_id'], 'path' => $target, 'alt_text' => 'Architectural concept — '.$concepts[$slug], 'sort_order' => 0, 'is_cover' => true];
            if ($existing) {
                Illuminate\Support\Facades\DB::table('project_images')->where('id', $existing->id)->update($data);
            } else {
                Illuminate\Support\Facades\DB::table('project_images')->insert($data);
            }
        }
    });
    echo 'Updated '.count($backup).' project covers. Metadata backup: '.$backupPath.PHP_EOL;
} else {
    echo 'No project covers require updating.'.PHP_EOL;
}
