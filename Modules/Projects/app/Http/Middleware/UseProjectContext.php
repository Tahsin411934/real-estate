<?php

namespace Modules\Projects\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UseProjectContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if(!$request->user() || !$request->is('admin','admin/*')) return $next($request);
        $root=DB::table('user_global_roles as r')->join('role_permissions as g','g.role_id','=','r.role_id')->join('permissions as p','p.id','=','g.permission_id')->where('r.user_id',$request->user()->id)->where('p.code','access.manage')->exists();
        $id=null;
        if($root) {
            $selected=$request->session()->get('platform.workspace_project_id');
            if(is_int($selected) && DB::table('projects')->where('id',$selected)->exists())$id=$selected;
        } else {
            $ids=DB::table('user_project_roles')->where('user_id',$request->user()->id)->distinct()->pluck('project_id');
            $owned=DB::table('project_subscriptions')->where('admin_user_id',$request->user()->id)->orderBy('id')->value('project_id');
            if($owned && $ids->contains($owned))$id=(int)$owned;
            elseif($ids->count()===1)$id=(int)$ids->first();
        }
        if($id) {
            foreach(['project_id','project'] as $field) {
                $value=$request->input($field);
                if($value!==null && $value!=='' && (!is_scalar($value) || !ctype_digit((string)$value) || (int)$value!==$id)) abort(403,'This account can only use its assigned project.');
            }
            $request->attributes->set('buildself.project_id',$id);
            if($request->isMethod('GET')) {
                $request->query->set('project',$id);$request->query->set('project_id',$id);
            } else {
                $request->merge(['project_id'=>$id]);
            }
        }
        return $next($request);
    }
}
