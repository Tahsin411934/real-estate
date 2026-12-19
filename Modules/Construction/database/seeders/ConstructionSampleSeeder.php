<?php

namespace Modules\Construction\Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Construction\Services\ConstructionAccess;
use Modules\Construction\Services\ConstructionProgress;
use RuntimeException;
use Throwable;

class ConstructionSampleSeeder extends Seeder
{
    public function run(): void
    {
        $access = app(AdminAccess::class);
        $actor = User::where('account_active',true)->orderBy('id')->get()->first(function (User $user) use ($access) {
            if (!in_array($user->member_portal_status,[null,'active'],true)) return false;
            foreach (['view','manage','publish'] as $permission) if ($access->projectIds($user,'construction.'.$permission) !== null) return false;
            return true;
        });
        if (!$actor) throw ValidationException::withMessages(['actor'=>'An active construction administrator with publishing permission is required.']);
        $projects = $access->visibleProjects($actor)->where('status','active')->whereNotNull('published_at')->orderBy('id')->limit(2)->pluck('id')->all();
        if (!$projects) throw ValidationException::withMessages(['projects'=>'Choose published active projects before adding construction demo data.']);
        $summary = $this->seedFor($actor,$projects);
        $this->command?->table(['Demo records added','Count'],collect($summary)->map(fn ($value,$key)=>[$key,$value])->values()->all());
        $this->command?->info('All demo records are labelled. Attached images are architectural illustrations, not live site photographs. Existing records were preserved.');
    }

    public function seedFor(User $actor, array $projectIds): array
    {
        abort_unless($actor->account_active && in_array($actor->member_portal_status,[null,'active'],true),403);
        $projectIds = array_values(array_unique(array_map('intval',$projectIds)));
        if (!$projectIds) throw ValidationException::withMessages(['projects'=>'Choose at least one project.']);
        foreach ($projectIds as $project) foreach (['manage','publish'] as $permission) app(ConstructionAccess::class)->authorize($actor,$project,$permission);
        $newPaths = [];
        try {
            return DB::transaction(function () use ($actor,$projectIds,&$newPaths) {
                $projects = DB::table('projects')->whereIn('id',$projectIds)->orderBy('id')->lockForUpdate()->get();
                $counts = ['milestones'=>0,'site_updates'=>0,'photos'=>0];$today = CarbonImmutable::now('Asia/Dhaka')->startOfDay();
                $service = app(ConstructionProgress::class);
                foreach ($projects as $position=>$project) {
                    $specs = [
                        ['site','Site preparation & mobilization','site_preparation','completed',100,-70,-55,-58,true],
                        ['foundation','Foundation and substructure','foundation','completed',100,-55,-30,-32,true],
                        ['structure','Structural frame — ongoing works','structure','in_progress',$position ? 60 : 45,-30,45,null,true],
                        ['masonry','Masonry and partition planning','masonry','planned',0,15,70,null,true],
                        ['services','First-fix services coordination','electrical_plumbing','on_hold',20,-8,-1,null,true],
                        ['handover','Internal handover preparation','handover','planned',0,90,120,null,false],
                    ];
                    $milestones = [];
                    foreach ($specs as [$key,$title,$stage,$status,$progress,$start,$target,$completed,$published]) {
                        $title = 'DEMO — '.$title;
                        $existing = DB::table('construction_milestones')->where('project_id',$project->id)->where('title',$title)->first();
                        if ($existing) { $milestones[$key] = $existing->id;continue; }
                        $milestones[$key] = $service->save('milestones',[
                            'project_id'=>$project->id,'title'=>$title,'stage'=>$stage,'status'=>$status,'progress'=>$progress,
                            'starts_on'=>$today->addDays($start)->toDateString(),'target_on'=>$today->addDays($target)->toDateString(),
                            'completed_on'=>$completed === null ? null : $today->addDays($completed)->toDateString(),'is_published'=>(int)$published,
                            'description'=>'Demo data — illustrative schedule for '.$project->name.'. Dates and progress are examples, not a live construction report.',
                        ],[],$actor);
                        $counts['milestones']++;
                    }
                    $sources = $this->photoSources((int)$project->id);
                    $updates = [
                        ['Foundation milestone briefing','foundation',-7,true,1,'Review of foundation completion and the next structural phase.'],
                        ['Structural work progress briefing','structure',-1,true,2,'Progress summary for the structural frame, with a look ahead to the next work package.'],
                        ['Internal quality checklist','handover',0,false,1,'Internal planning example awaiting review before being shared with members.'],
                    ];
                    foreach ($updates as [$title,$milestone,$days,$published,$photos,$description]) {
                        $title = 'DEMO — '.$title;
                        if (DB::table('construction_updates')->where('project_id',$project->id)->where('title',$title)->exists()) continue;
                        $files = [];
                        for ($index=0;$index<$photos;$index++) {
                            $source = $sources[($index + ($published ? 0 : 2)) % count($sources)];
                            $files[] = new UploadedFile($source,basename($source),null,null,true);
                        }
                        $id = $service->save('updates',[
                            'project_id'=>$project->id,'milestone_id'=>$milestones[$milestone],'title'=>$title,
                            'body'=>"Demo data — {$description}\n\nThis is an illustrative update for {$project->name}; it does not represent an actual site inspection.\n\nImage note: attached images are architectural illustrations from the project gallery, not current construction photographs.",
                            'observed_on'=>$today->addDays($days)->toDateString(),'is_published'=>(int)$published,
                        ],$files,$actor);
                        $paths = DB::table('construction_images')->where('update_id',$id)->pluck('path')->all();
                        array_push($newPaths,...$paths);$counts['site_updates']++;$counts['photos']+=count($paths);
                    }
                }
                return $counts;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
    }

    private function photoSources(int $project): array
    {
        $disk = Storage::disk('local');$paths = [];
        foreach (DB::table('project_images')->where('project_id',$project)->orderByDesc('is_cover')->orderBy('sort_order')->orderBy('id')->pluck('path') as $path) {
            if ($disk->exists($path) && $disk->size($path)<=3*1024*1024) $paths[] = $disk->path($path);
        }
        if (!$paths) {
            $fallback = public_path('website/apartments-at-dusk-800.webp');
            if (!is_file($fallback)) throw new RuntimeException('A project illustration is required before adding construction demo photos.');
            $paths[] = $fallback;
        }
        return $paths;
    }
}
