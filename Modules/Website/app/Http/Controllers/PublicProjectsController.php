<?php

namespace Modules\Website\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicProjectsController
{
    public function home(Request $request): View
    {
        return view('website::index', $this->listing($request, false));
    }

    public function index(Request $request): View
    {
        return view('website::projects.index', $this->listing($request, true));
    }

    private function listing(Request $request, bool $paginate): array
    {
        $filter = $request->query('status', 'all');
        abort_unless(in_array($filter, ['all', 'ongoing', 'upcoming', 'completed'], true), 404);
        $counts = $this->published()->selectRaw('projects.status, COUNT(*) as total')->groupBy('projects.status')->pluck('total', 'status');
        $counts = ['all' => $counts->sum(), 'ongoing' => $counts['active'] ?? 0, 'upcoming' => $counts['upcoming'] ?? 0, 'completed' => $counts['completed'] ?? 0];
        $query = $this->cards();
        if ($filter !== 'all') $query->where('projects.status', $filter === 'ongoing' ? 'active' : $filter);
        $featuredProject = (clone $query)->whereNotNull('projects.featured_rank')->first();
        if ($featuredProject) $query->where('projects.id', '<>', $featuredProject->id);
        $projects = $paginate ? $query->paginate(12)->withQueryString() : $query->limit(6)->get();

        return compact('featuredProject', 'projects', 'counts', 'filter');
    }

    public function show(string $slug): View
    {
        $project = $this->cards()->where('projects.slug', $slug)
            ->addSelect('projects.code', 'projects.public_details')->first();
        abort_if($project === null, 404);

        $images = DB::table('project_images')->where('project_id', $project->id)
            ->orderByDesc('is_cover')->orderBy('sort_order')->orderBy('id')->get(['id', 'alt_text']);

        $details = json_decode($project->public_details ?? '{}', true) ?: [];

        return view('website::projects.show', compact('project', 'images', 'details'));
    }

    public function image(string $slug, int $image, Request $request): StreamedResponse
    {
        $path = $this->published()->where('projects.slug', $slug)
            ->join('project_images as photo', 'photo.project_id', '=', 'projects.id')
            ->where('photo.id', $image)->value('photo.path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        $modified = $disk->lastModified($path);
        $response = $disk->response($path, null, ['Cache-Control' => 'private, max-age=300, must-revalidate']);
        $response->setEtag(sha1($path.'|'.$modified.'|'.$disk->size($path)));
        $response->setLastModified(new \DateTimeImmutable('@'.$modified));
        $response->isNotModified($request);

        return $response;
    }

    private function published(): Builder
    {
        return DB::table('projects')
            ->join('project_images as cover', 'cover.project_id', '=', 'projects.id')
            ->where('cover.is_cover', true)
            ->whereIn('projects.status', ['active', 'upcoming', 'completed'])
            ->where('projects.published_at', '<=', now()->utc());
    }

    private function cards(): Builder
    {
        return $this->published()->select([
            'projects.id', 'projects.status', 'projects.address', 'projects.name', 'projects.slug', 'projects.district', 'projects.description',
            'projects.featured_rank', 'cover.id as cover_id', 'cover.alt_text as cover_alt',
        ])->selectSub(DB::table('properties')->selectRaw('COUNT(*)')->whereColumn('project_id', 'projects.id')->where('type', 'flat'), 'unit_count')
            ->selectSub(DB::table('properties')->selectRaw('MIN(price_per_sqft)')->whereColumn('project_id', 'projects.id')->where('type', 'flat'), 'min_sqft_rate')
            ->selectSub(DB::table('properties')->selectRaw('MAX(price_per_sqft)')->whereColumn('project_id', 'projects.id')->where('type', 'flat'), 'max_sqft_rate')
            ->selectSub(DB::table('building_floors')->selectRaw('COUNT(*)')->whereColumn('project_id', 'projects.id')->where('level', '>', 0), 'floor_count')
            ->selectSub(DB::table('properties')->selectRaw('MIN(bedrooms)')->whereColumn('project_id', 'projects.id')->where('type', 'flat'), 'min_beds')
            ->selectSub(DB::table('properties')->selectRaw('MAX(bedrooms)')->whereColumn('project_id', 'projects.id')->where('type', 'flat'), 'max_beds')
            ->selectSub(DB::table('properties')->selectRaw('SUM(area_sqft)')->whereColumn('project_id', 'projects.id')->where('type', 'land'), 'land_sqft')
            ->orderByRaw('CASE WHEN projects.featured_rank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('projects.featured_rank')
            ->orderByDesc('projects.published_at')->orderByDesc('projects.id');
    }
}
