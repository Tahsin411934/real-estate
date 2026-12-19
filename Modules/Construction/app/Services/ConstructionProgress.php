<?php

namespace Modules\Construction\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;
use Throwable;

class ConstructionProgress
{
    public const STAGES = ['site_preparation'=>'Site preparation', 'foundation'=>'Foundation', 'structure'=>'Structure', 'masonry'=>'Masonry',
        'electrical_plumbing'=>'Electrical & plumbing', 'finishing'=>'Finishing', 'landscaping'=>'Landscaping', 'handover'=>'Handover', 'other'=>'Other'];
    public const STATUSES = ['planned'=>'Planned', 'in_progress'=>'In progress', 'on_hold'=>'On hold', 'completed'=>'Completed'];

    public function __construct(private ConstructionAccess $access) {}

    public static function table(string $kind): string
    {
        return $kind === 'milestones' ? 'construction_milestones' : 'construction_updates';
    }

    public function save(string $kind, array $data, array $files, User $actor, ?int $id = null): int
    {
        $project = (int) $data['project_id'];
        $this->access->authorize($actor, $project, 'manage');
        if ($data['is_published']) $this->access->authorize($actor, $project, 'publish');
        $newPaths = []; $removedPaths = [];
        try {
            if ($kind === 'updates') foreach ($files as $file) {
                $path = $file->store('construction', 'local');
                if (!$path) throw new \RuntimeException('Unable to store a construction photo. Please retry.');
                $newPaths[] = $path;
            }
            $saved = DB::transaction(function () use ($kind, $data, $actor, $id, $project, $newPaths, &$removedPaths) {
                $before = $id ? DB::table(self::table($kind))->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($before, 404);
                    $this->access->authorize($actor, (int) $before->project_id, 'manage');
                    abort_unless((int) $before->project_id === $project, 422, 'A construction record cannot be moved to another project.');
                    if ($before->published_at) $this->access->authorize($actor, $project, 'publish');
                    abort_unless((int) $before->lock_version === (int) $data['lock_version'], 409, 'This record has changed. Reload before saving to avoid overwriting another update.');
                }
                $values = $kind === 'milestones' ? $this->milestoneValues($data) : $this->updateValues($data, $project);
                $values += ['project_id' => $project, 'title' => $data['title'], 'updated_by' => $actor->id,
                    'published_at' => $data['is_published'] ? ($before?->published_at ?? now()) : null,
                    'published_by' => $data['is_published'] ? ($before?->published_by ?? $actor->id) : null,
                    'lock_version' => ($before?->lock_version ?? 0) + 1, 'updated_at' => now()];
                if ($id) DB::table(self::table($kind))->where('id', $id)->update($values);
                else $id = DB::table(self::table($kind))->insertGetId($values + ['created_by' => $actor->id, 'created_at' => now()]);

                if ($kind === 'updates') {
                    $images = DB::table('construction_images')->where('update_id', $id)->orderBy('id')->lockForUpdate()->get();
                    $remove = collect($data['remove_images'] ?? [])->map(fn ($image) => (int) $image);
                    if ($remove->diff($images->pluck('id'))->isNotEmpty()) throw ValidationException::withMessages(['remove_images' => 'Select photos that belong to this site update.']);
                    if ($images->count() - $remove->count() + count($newPaths) > 8) throw ValidationException::withMessages(['images' => 'Keep a maximum of 8 photos per update. Remove an existing photo before adding more.']);
                    $removedPaths = $images->whereIn('id', $remove)->pluck('path')->all();
                    DB::table('construction_images')->whereIn('id', $remove)->where('update_id', $id)->delete();
                    $position = (int) $images->max('sort_order');
                    foreach ($newPaths as $path) DB::table('construction_images')->insert(['update_id' => $id, 'path' => $path, 'sort_order' => ++$position, 'created_at' => now()]);
                }
                DB::table('construction_activity')->insert([
                    'project_id' => $project, 'actor_user_id' => $actor->id, 'subject_type' => $kind, 'subject_id' => $id,
                    'action' => $before ? 'updated' : 'created', 'changes' => json_encode(['before' => $before, 'after' => $values,
                        'photos_added' => count($newPaths), 'photos_removed' => count($removedPaths)], JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);
                return $id;
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
        if ($removedPaths && !Storage::disk('local')->delete($removedPaths)) Log::warning('Construction photo cleanup requires retry.', ['paths' => $removedPaths]);
        return $saved;
    }

    private function milestoneValues(array $data): array
    {
        $progress = (int) $data['progress']; $status = $data['status'];
        if (($status === 'completed') !== ($progress === 100)) throw ValidationException::withMessages(['progress' => 'A completed milestone must be at 100%. Other statuses must be below 100%.']);
        if ($status === 'planned' && $progress !== 0) throw ValidationException::withMessages(['progress' => 'A planned milestone must be at 0%. Choose In progress or On hold for work already started.']);
        $completed = $data['completed_on'] ?? null;
        if ($status === 'completed' && !$completed) throw ValidationException::withMessages(['completed_on' => 'Provide the actual completion date.']);
        if ($status !== 'completed' && $completed) throw ValidationException::withMessages(['completed_on' => 'Only completed milestones can have a completion date.']);
        if ($completed && !empty($data['starts_on']) && $completed < $data['starts_on']) throw ValidationException::withMessages(['completed_on' => 'Completion cannot be before the start date.']);
        return ['stage' => $data['stage'], 'description' => $data['description'] ?? null, 'starts_on' => $data['starts_on'] ?? null,
            'target_on' => $data['target_on'], 'completed_on' => $completed, 'progress' => $progress, 'status' => $status];
    }

    private function updateValues(array $data, int $project): array
    {
        if (!empty($data['milestone_id'])) {
            $milestone = DB::table('construction_milestones')->where('id', $data['milestone_id'])->where('project_id', $project)->first();
            if (!$milestone) throw ValidationException::withMessages(['milestone_id' => 'Choose a milestone from this project.']);
            if ($data['is_published'] && !$milestone->published_at) throw ValidationException::withMessages(['milestone_id' => 'Publish the linked milestone before publishing this site update.']);
        }
        return ['body' => $data['body'], 'observed_on' => $data['observed_on'], 'milestone_id' => $data['milestone_id'] ?? null];
    }
}
