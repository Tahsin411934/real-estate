<?php

namespace Modules\AccessControl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->account_active === false) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Your account is inactive. Contact the office.']);
        }
        if ($request->user()?->member_portal_status === 'invited') {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        if ($request->user()?->member_portal_status === 'suspended' && ! $request->routeIs('logout')) {
            abort(403, 'Portal access is suspended. Contact the office.');
        }

        if($request->user() && $request->is('admin','admin/*','dashboard','member/*')) {
            $db=\Illuminate\Support\Facades\DB::class;
            $root=$db::table('user_global_roles as r')->join('role_permissions as g','g.role_id','=','r.role_id')->join('permissions as p','p.id','=','g.permission_id')->where('r.user_id',$request->user()->id)->where('p.code','access.manage')->exists();
            if(!$root) {
                $access=app(\Modules\Projects\Services\SubscriptionAccess::class);
                $ids=$db::table('user_project_roles')->where('user_id',$request->user()->id)->pluck('project_id')->map(fn ($id)=>(int)$id)->unique()->values()->all();
                if($ids && count($access->blockedProjectIds($ids))===count($ids)) abort(403,'Project access is suspended or its free subscription has expired. Contact your administrator to activate a paid plan.');
                if($request->is('dashboard','member/*')) {
                    $memberProject=$db::table('member_profiles')->where('user_id',$request->user()->id)->value('project_id');
                    if($memberProject && $access->blockedProjectIds([(int)$memberProject])) abort(403,'Project portal access is currently unavailable. Contact your administrator.');
                }
            }
        }

        return $next($request);
    }
}
