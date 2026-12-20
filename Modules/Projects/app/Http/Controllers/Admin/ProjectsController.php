<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Projects\Http\Requests\SaveProjectRequest;
use Modules\Projects\Support\ProjectGallery;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class ProjectsController
{
    private const FORM_FIELDS = ['code', 'name', 'slug', 'address', 'district', 'description', 'status'];

    public function __construct(private ProjectGallery $gallery) {}

    public function index(Request $request, AdminAccess $access): View
    {
        $query=$access->visibleProjects($request->user());
        $owned=DB::table('project_subscriptions')->where('admin_user_id',$request->user()->id)->orderBy('id')->value('project_id');
        if($owned && !$access->hasGlobal($request->user(),'access.manage')) $query->where('id',$owned);
        $visible=$query->limit(2)->get();
        if($visible->count()===1) {
            $project=$visible->first();
            app(\Modules\Projects\Services\ProjectSubscription::class)->accrue($project->id);
            $subscription=DB::table('project_subscriptions as s')->join('users as u','u.id','=','s.admin_user_id')->where('s.project_id',$project->id)->select('s.*','u.name as admin_name','u.email as admin_email')->first();
            $images=$this->gallery->images($project->id);
            $counts=[
                'Buildings'=>DB::table('buildings')->where('project_id',$project->id)->count(),
                'Floors'=>DB::table('building_floors')->where('project_id',$project->id)->count(),
                'Flats'=>DB::table('properties')->where('project_id',$project->id)->where('type','flat')->count(),
                'Members'=>DB::table('member_profiles')->where('project_id',$project->id)->count(),
            ];
            $dueMinor=$subscription ? DB::table('project_subscription_invoices')->where('subscription_id',$subscription->id)->whereNull('paid_at')->where('due_on','<=',today('Asia/Dhaka')->toDateString())->sum('amount_minor') : 0;
            return view('projects::admin.profile',compact('project','subscription','images','counts','dueMinor'));
        }
        return view('projects::admin.index');
    }

    public function data(Request $request, AdminAccess $access): JsonResponse
    {
        $query = $access->visibleProjects($request->user())
            ->select(['id', 'code', 'name', 'district', 'status']);
        $owned=DB::table('project_subscriptions')->where('admin_user_id',$request->user()->id)->orderBy('id')->value('project_id');
        if($owned && !$access->hasGlobal($request->user(),'access.manage'))$query->where('id',$owned);

        return DataTables::of($query)->addColumn('actions', function ($project) {
            if (Gate::denies('update-admin-project', (int) $project->id)) {
                return '';
            }

            return view('components.action-btn', [
                'editUrl' => route('admin.projects.edit', $project->id),
                'editDialog' => 'project-drawer',
            ])->render();
        })->rawColumns(['actions'])->toJson();
    }

    public function edit(int $project, Request $request, AdminAccess $access): JsonResponse
    {
        Gate::authorize('update-admin-project', $project);
        $record = $access->visibleProjects($request->user())->where('id', $project)->first();
        abort_if($record === null, 404);
        $images = $this->gallery->images($project);

        return response()->json([
            'data' => $this->fields($record) + ['publish' => $record->published_at !== null],
            'images' => $images->map(fn ($image) => [
                'id' => $image->id,
                'alt' => $image->alt_text,
                'cover' => (bool) $image->is_cover,
                'url' => route('admin.projects.image', [$project, $image->id]),
            ]),
            'version' => $this->version($record, $images),
            'update_url' => route('admin.projects.update', $project),
        ]);
    }

    public function image(int $project, int $image, Request $request, AdminAccess $access): StreamedResponse
    {
        abort_unless($access->visibleProjects($request->user())->where('id',$project)->exists(),404);
        $path = DB::table('project_images')->where('project_id', $project)->where('id', $image)->value('path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function store(SaveProjectRequest $request): JsonResponse
    {
        try {
            $id = $this->saveWithUploads($request, function (array $paths) use ($request) {
                $id = DB::table('projects')->insertGetId($this->saveFields($request) + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->gallery->save($id, collect(), $paths, $request->validated('cover'), $request->boolean('publish'));
                $this->logChange($request, $id, 'project.created');

                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateResponse();
        }

        return response()->json(['id' => $id, 'message' => 'Project created.'], 201);
    }

    public function update(int $project, SaveProjectRequest $request, AdminAccess $access): JsonResponse
    {
        try {
            $this->saveWithUploads($request, function (array $paths) use ($project, $request, $access) {
                $query = $access->visibleProjects($request->user())->where('id', $project);
                $record = (clone $query)->lockForUpdate()->first();
                abort_if($record === null, 404);
                $images = $this->gallery->images($project);
                abort_unless(hash_equals($this->version($record, $images), $request->validated('version')), 409,
                    'This project has changed. Close the drawer and reopen it before saving.');

                $fields = $this->saveFields($request, $record);
                $this->gallery->save($project, $images, $paths, $request->validated('cover'), $fields['published_at'] !== null);
                $query->update($fields + ['updated_at' => now()]);
                $this->logChange($request, $project, 'project.updated');
            });
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateResponse();
        }

        return response()->json(['id' => $project, 'message' => 'Project updated.']);
    }

    private function fields(object $project): array
    {
        return array_intersect_key((array) $project, array_flip([...self::FORM_FIELDS, 'featured_rank']));
    }

    private function version(object $project, \Illuminate\Support\Collection $images): string
    {
        return hash('sha256', json_encode([$this->fields($project), $project->published_at, $images], JSON_THROW_ON_ERROR));
    }

    private function saveFields(SaveProjectRequest $request, ?object $record = null): array
    {
        $publishedAt = $record?->published_at;
        $publish = $request->boolean('publish', $publishedAt !== null)
            && in_array($request->validated('status'), ['active', 'upcoming', 'completed'], true);

        return $request->safe()->only([...self::FORM_FIELDS, 'featured_rank']) + [
            'published_at' => $publish ? ($publishedAt ?? now()->utc()) : null,
        ];
    }

    private function saveWithUploads(SaveProjectRequest $request, \Closure $save): mixed
    {
        return $this->gallery->withUploads(
            $request->file('images', []),
            fn (array $paths) => DB::transaction(fn () => $save($paths), 3),
        );
    }

    private function logChange(Request $request, int $project, string $action): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->getKey(),
            'project_id' => $project,
            'action' => $action,
            'subject_type' => 'project',
            'subject_id' => $project,
        ]);
    }

    private function duplicateResponse(): JsonResponse
    {
        return response()->json(['message' => 'This project code or URL slug is already in use.'], 409);
    }
}
