<?php

namespace Modules\Dashboard\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, AdminAccess $access): View|\Illuminate\Http\RedirectResponse
    {
        if ($access->hasGlobal($request->user(), 'access.manage') && $access->workspaceProjectId($request->user()) === null) return redirect()->route('platform.dashboard');
        $projects = $access->visibleProjects($request->user());
        $bookingIds = $access->projectIds($request->user(), 'bookings.view');
        $bookings = DB::table('property_bookings');
        if ($bookingIds !== null) $bookings->whereIn('project_id', $bookingIds);
        $inquiries=app(\Modules\Sales\Services\InquiryVisibility::class)->query();

        return view('dashboard::index', [
            'projectCount' => (clone $projects)->count(),
            'projectStatuses' => (clone $projects)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'recentProjects' => (clone $projects)->orderByDesc('id')->limit(5)->get(['id', 'name', 'district', 'status']),
            'memberCount' => Gate::allows('view-members') ? app(\Modules\Members\Services\MemberVisibility::class)->query()->count() : null,
            'bookingCount' => Gate::allows('view-bookings') ? $bookings->count() : null,
            'inquiryCount' => Gate::allows('view-contact-messages') ? (clone $inquiries)->count() : null,
            'recentInquiries' => Gate::allows('view-contact-messages')
                ? (clone $inquiries)->latest('id')->limit(4)->get(['name', 'phone', 'created_at']) : collect(),
        ]);
    }
}
