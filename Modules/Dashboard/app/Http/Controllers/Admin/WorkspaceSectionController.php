<?php

namespace Modules\Dashboard\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Services\ProjectContext;
use Modules\Dashboard\Services\ProjectOverview;

class WorkspaceSectionController
{
    public function __invoke(string $section,Request $request)
    {
        $project=app(ProjectContext::class)->current($request->user());abort_unless($project,403);
        $definitions=collect(config('admin-navigation'))->keyBy('key');
        $tools=match($section) {
            'buildings'=>[
                ['label'=>'Buildings & Floors','route'=>'admin.inventory.index','parameters'=>['kind'=>'buildings'],'ability'=>'view-admin-inventory','icon'=>'building'],
                ['label'=>'Units / Properties','route'=>'admin.inventory.index','parameters'=>['kind'=>'properties'],'ability'=>'view-admin-inventory','icon'=>'building'],
                ['label'=>'Unit Allotments','route'=>'admin.ownership.index','parameters'=>['kind'=>'allotments'],'ability'=>'view-ownership','icon'=>'building'],
                ['label'=>'Property Availability','route'=>'admin.inventory.index','parameters'=>['kind'=>'availability'],'ability'=>'view-admin-inventory','icon'=>'building'],
            ],
            'inventory'=>[
                ['label'=>'Material Catalog','route'=>'admin.materials.index','parameters'=>['kind'=>'catalog'],'ability'=>'view-materials','icon'=>'box'],
                ['label'=>'Project Stock','route'=>'admin.materials.index','parameters'=>['kind'=>'stock'],'ability'=>'view-materials','icon'=>'box'],
                ['label'=>'Stock Receipts & Issues','route'=>'admin.materials.index','parameters'=>['kind'=>'transactions'],'ability'=>'view-materials','icon'=>'box'],
                ['label'=>'Stock Movement History','route'=>'admin.materials.index','parameters'=>['kind'=>'movements'],'ability'=>'view-materials','icon'=>'chart'],
            ],
            'requisitions'=>[
                ['label'=>'Create Requisition','route'=>'admin.materials.index','parameters'=>['kind'=>'requisitions','create'=>1],'ability'=>'request-materials','icon'=>'box'],
                ['label'=>'All Requisitions','route'=>'admin.materials.index','parameters'=>['kind'=>'requisitions'],'ability'=>'view-materials','icon'=>'box'],
                ['label'=>'Review & Approve','route'=>'admin.materials.index','parameters'=>['kind'=>'approvals'],'ability'=>'approve-materials','icon'=>'shield'],
            ],
            'construction'=>[
                ['label'=>'Construction Milestones','route'=>'admin.construction.index','parameters'=>['kind'=>'milestones'],'ability'=>'view-construction','icon'=>'building'],
                ['label'=>'Site Updates','route'=>'admin.construction.index','parameters'=>['kind'=>'updates'],'ability'=>'view-construction','icon'=>'building'],
            ],
            default=>$definitions->get($section)['items'] ?? [],
        };
        $items=collect($tools)->filter(fn($item)=>Gate::allows($item['ability']) && (isset($item['route']) ? Route::has($item['route']) : ($item['planned'] ?? false)))->values();
        abort_unless($items->isNotEmpty(),403);
        $title=match($section){'buildings'=>'Building & Unit','inventory'=>'Inventory Dashboard','requisitions'=>'Requisition Dashboard','construction'=>'Construction Update / Milestone',default=>ucwords(strtolower($definitions->get($section)['label'] ?? $section))};
        $stock=$section==='inventory' ? app(ProjectOverview::class)->stock($project->id) : null;
        $related=collect(match($section) {
            'finance'=>[
                ['label'=>'Payments & Receipts','route'=>'admin.payments.index','ability'=>'view-payments','icon'=>'wallet'],
                ['label'=>'Member Ledger','route'=>'admin.ledger.index','ability'=>'view-ledger','icon'=>'wallet'],
            ],
            'buildings'=>[
                ['label'=>'Property Inquiries','route'=>'admin.property-inquiries.index','ability'=>'view-contact-messages','icon'=>'users'],
                ['label'=>'Bookings','route'=>'admin.bookings.index','ability'=>'view-bookings','icon'=>'calendar'],
                ['label'=>'Sale Agreements','route'=>'admin.agreements.index','ability'=>'view-agreements','icon'=>'building'],
            ],default=>[],
        })->filter(fn($item)=>Gate::allows($item['ability']));
        $requisitions=$section==='requisitions' ? DB::table('material_requisitions')->where('project_id',$project->id)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total','status') : null;
        return view('dashboard::workspace-section',compact('section','project','title','items','stock','requisitions','related'));
    }
}
