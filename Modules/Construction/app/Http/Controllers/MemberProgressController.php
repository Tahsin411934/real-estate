<?php

namespace Modules\Construction\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Construction\Services\ConstructionAccess;
use Modules\Construction\Services\SitePhotos;

class MemberProgressController
{
    public function __construct(private ConstructionAccess $access) {}

    public function index(Request $request)
    {
        $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        $ids = $this->access->memberProjectIds($request->user());
        if ($request->filled('project')) abort_unless($ids->contains((int) $request->project), 403);
        $projects = DB::table('projects')->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);
        $selected = $request->filled('project') ? [(int) $request->project] : $ids->all();
        $milestoneQuery = DB::table('construction_milestones as m')->join('projects as p', 'p.id', '=', 'm.project_id')
            ->whereIn('m.project_id', $selected)->whereNotNull('m.published_at');
        $summary = (clone $milestoneQuery)->selectRaw('COUNT(*) as total, COALESCE(AVG(m.progress),0) as average_progress')->first();
        $milestones = $milestoneQuery->select('m.*', 'p.name as project_name')->orderBy('m.target_on')->orderBy('m.id')->paginate(12, ['*'], 'milestones_page')->withQueryString();
        $updates = DB::table('construction_updates as u')->join('projects as p', 'p.id', '=', 'u.project_id')
            ->whereIn('u.project_id', $selected)->whereNotNull('u.published_at')->select('u.id', 'u.title', 'u.observed_on', 'u.project_id', 'p.name as project_name')
            ->selectSub(DB::table('construction_images')->whereColumn('update_id', 'u.id')->orderBy('sort_order')->orderBy('id')->limit(1)->select('id'), 'cover_id')
            ->selectSub(DB::table('construction_images')->whereColumn('update_id', 'u.id')->selectRaw('COUNT(*)'), 'photo_count')
            ->orderByDesc('u.observed_on')->orderByDesc('u.id')->paginate(6, ['*'], 'updates_page')->withQueryString();
        return response()->view('construction::member.index', compact('projects', 'milestones', 'updates', 'summary'))->header('Cache-Control', 'private, no-store');
    }

    public function show(int $update, Request $request)
    {
        $ids = $this->access->memberProjectIds($request->user());
        $record = DB::table('construction_updates as u')->join('projects as p', 'p.id', '=', 'u.project_id')
            ->whereIn('u.project_id', $ids)->whereNotNull('u.published_at')->where('u.id', $update)
            ->first(['u.id', 'u.title', 'u.body', 'u.observed_on', 'u.project_id', 'u.milestone_id', 'p.name as project_name']);
        abort_unless($record, 404);
        $images = DB::table('construction_images')->where('update_id', $record->id)->orderBy('sort_order')->orderBy('id')->get(['id']);
        $milestone = $record->milestone_id ? DB::table('construction_milestones')->where('project_id', $record->project_id)->where('id', $record->milestone_id)->whereNotNull('published_at')->value('title') : null;
        return response()->view('construction::member.show', compact('record', 'images', 'milestone'))->header('Cache-Control', 'private, no-store');
    }

    public function image(int $image, Request $request, SitePhotos $photos)
    {
        $ids = $this->access->memberProjectIds($request->user());
        $photo = $photos->find($image);
        abort_unless($photo->published_at && $ids->contains((int) $photo->project_id), 404);
        return $photos->response($photo, $request);
    }
}
