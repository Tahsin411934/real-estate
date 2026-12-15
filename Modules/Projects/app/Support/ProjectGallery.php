<?php

namespace Modules\Projects\Support;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProjectGallery
{
    public function images(int $project): Collection
    {
        return DB::table('project_images')->where('project_id', $project)
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    public function withUploads(array $files, Closure $save): mixed
    {
        $paths = [];

        try {
            foreach ($files as $file) {
                $path = $file->store('projects', 'local');

                if ($path === false) {
                    throw new RuntimeException('Unable to store the project image.');
                }

                $paths[] = $path;
            }

            return $save($paths);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);

            throw $exception;
        }
    }

    public function save(int $project, Collection $images, array $paths, ?string $selection, bool $publish): void
    {
        if ($images->count() + count($paths) > 20) {
            throw ValidationException::withMessages(['images' => 'A project can have up to 20 gallery images.']);
        }

        $cover = $images->firstWhere('is_cover', true)?->id;
        $positions = [];
        $position = (int) $images->max('sort_order');
        foreach ($paths as $index => $path) {
            $positions[$index] = DB::table('project_images')->insertGetId([
                'project_id' => $project,
                'path' => $path,
                'sort_order' => ++$position,
            ]);
        }

        if ($selection !== null) {
            [$source, $index] = explode(':', $selection, 2);
            $cover = $source === 'new'
                ? ($positions[(int) $index] ?? null)
                : $images->firstWhere('id', (int) $index)?->id;

            if ($cover === null) {
                throw ValidationException::withMessages(['cover' => 'Choose a main image from this project gallery.']);
            }
        }

        if ($publish && $cover === null) {
            throw ValidationException::withMessages(['cover' => 'Choose a main image before publishing.']);
        }

        if ($selection !== null) {
            $query = DB::table('project_images')->where('project_id', $project);
            (clone $query)->where('is_cover', true)->update(['is_cover' => null]);
            $query->where('id', $cover)->update(['is_cover' => true]);
        }
    }
}
