<?php

namespace Modules\Construction\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Construction\Http\Requests\SaveConstructionRequest;
use Modules\Construction\Services\ConstructionAccess;
use Modules\Construction\Services\ConstructionProgress;
use Modules\Construction\Services\SitePhotos;
use Yajra\DataTables\Facades\DataTables;

class ConstructionController
{
    public function __construct(private ConstructionAccess $access, private ConstructionProgress $progress) {}

    private function filters(Request $request): void
    {
        $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('project')) $this->access->authorize($request->user(), (int) $request->project);
    }

    public function index(string $kind, Request $request)
    {
        $this->filters($request);
        $projects = $this->access->scope(DB::table('projects'), $request->user(), 'id')->orderBy('name')->get(['id', 'name']);
        $canCreate = $this->access->scope(DB::table('projects'), $request->user(), 'id', 'manage')->exists();
        $milestones = $this->access->scope(DB::table('construction_milestones'), $request->user())->when($request->filled('project'), fn ($q) => $q->where('project_id', $request->project));
        $updates = $this->access->scope(DB::table('construction_updates'), $request->user())->when($request->filled('project'), fn ($q) => $q->where('project_id', $request->project));
        $stats = ['milestones' => (clone $milestones)->count(), 'completed' => (clone $milestones)->where('status', 'completed')->count(),
            'overdue' => (clone $milestones)->where('status', '<>', 'completed')->where('target_on', '<', now('Asia/Dhaka')->toDateString())->count(),
            'updates' => (clone $updates)->whereNotNull('published_at')->count()];
        return view('construction::admin.index', compact('kind', 'projects', 'canCreate', 'stats'));
    }

    public function data(string $kind, Request $request)
    {
        $this->filters($request);
        $query = $this->access->scope(DB::table(ConstructionProgress::table($kind).' as record'), $request->user(), 'record.project_id')
            ->join('projects as p', 'p.id', '=', 'record.project_id')->select('record.*', 'p.name as project_name');
        if ($request->filled('project')) $query->where('record.project_id', $request->project);
        return DataTables::query($query)
            ->addColumn('visibility', fn ($row) => $row->published_at ? 'Published' : 'Internal draft')
            ->editColumn('progress', fn ($row) => isset($row->progress) ? $row->progress.'%' : '')
            ->editColumn('stage', fn ($row) => isset($row->stage) ? ConstructionProgress::STAGES[$row->stage] : '')
            ->editColumn('status', fn ($row) => isset($row->status) ? ConstructionProgress::STATUSES[$row->status] : '')
            ->addColumn('actions', function ($row) use ($kind, $request) {
                $view = '<a class="row-action-btn" href="'.e(route('admin.construction.show', [$kind, $row->id])).'" aria-label="View details"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>';
                if ($this->editable($row, $request)) $view .= ' <a class="row-action-btn" href="'.e(route('admin.construction.edit', [$kind, $row->id])).'" aria-label="Edit record"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>';
                return $view;
            })->rawColumns(['actions'])->toJson();
    }

    private function editable(object $record, Request $request): bool
    {
        return $this->access->allows($request->user(), (int) $record->project_id, 'manage')
            && (!$record->published_at || $this->access->allows($request->user(), (int) $record->project_id, 'publish'));
    }

    private function record(string $kind, int $id, Request $request): object
    {
        $row = DB::table(ConstructionProgress::table($kind).' as record')->join('projects as p', 'p.id', '=', 'record.project_id')
            ->where('record.id', $id)->first(['record.*', 'p.name as project_name']);
        abort_unless($row, 404);
        $this->access->authorize($request->user(), (int) $row->project_id);
        return $row;
    }

    public function create(string $kind, Request $request)
    {
        $this->filters($request);
        return $this->form($kind, $request);
    }

    public function edit(string $kind, int $record, Request $request)
    {
        $row = $this->record($kind, $record, $request);
        abort_unless($this->editable($row, $request), 403, 'Published records require publishing permission to edit.');
        return $this->form($kind, $request, $row);
    }

    private function form(string $kind, Request $request, ?object $record = null)
    {
        $projects = $this->access->scope(DB::table('projects'), $request->user(), 'id', 'manage')
            ->when($record, fn ($q) => $q->where('id', $record->project_id))->orderBy('name')->get(['id', 'name']);
        abort_if($projects->isEmpty(), 403);
        $publishIds = $projects->filter(fn ($p) => $this->access->allows($request->user(), (int) $p->id, 'publish'))->pluck('id')->map(fn ($id) => (int) $id)->values();
        $milestones = $kind === 'updates' ? DB::table('construction_milestones')->whereIn('project_id', $projects->pluck('id'))->orderBy('target_on')->get(['id', 'project_id', 'title', 'published_at']) : collect();
        $images = $kind === 'updates' && $record ? DB::table('construction_images')->where('update_id', $record->id)->orderBy('sort_order')->get(['id']) : collect();
        return view('construction::admin.form', compact('kind', 'record', 'projects', 'publishIds', 'milestones', 'images'));
    }

    public function store(string $kind, SaveConstructionRequest $request)
    {
        return $this->save($kind, $request);
    }

    public function update(string $kind, int $record, SaveConstructionRequest $request)
    {
        return $this->save($kind, $request, $record);
    }

    private function save(string $kind, SaveConstructionRequest $request, ?int $id = null)
    {
        $id = $this->progress->save($kind, $request->validated(), $request->file('images', []), $request->user(), $id);
        $request->session()->flash('construction_success', 'Construction record saved.');
        $url = route('admin.construction.show', [$kind, $id]);
        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function show(string $kind, int $record, Request $request)
    {
        $record = $this->record($kind, $record, $request);
        $canEdit = $this->editable($record, $request);
        $images = $kind === 'updates' ? DB::table('construction_images')->where('update_id', $record->id)->orderBy('sort_order')->get(['id']) : collect();
        $linkedMilestone = $kind === 'updates' && $record->milestone_id ? DB::table('construction_milestones')->where('id', $record->milestone_id)->value('title') : null;
        $history = DB::table('construction_activity as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_user_id')
            ->where('a.project_id', $record->project_id)->where('a.subject_type', $kind)->where('a.subject_id', $record->id)
            ->orderByDesc('a.id')->limit(20)->get(['a.*', 'u.name as actor_name']);
        return view('construction::admin.show', compact('kind', 'record', 'canEdit', 'images', 'history', 'linkedMilestone'));
    }

    public function image(int $image, Request $request, SitePhotos $photos)
    {
        $photo = $photos->find($image);
        $this->access->authorize($request->user(), (int) $photo->project_id);
        return $photos->response($photo, $request);
    }
}
