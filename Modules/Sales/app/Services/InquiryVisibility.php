<?php

namespace Modules\Sales\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Services\AdminAccess;

class InquiryVisibility
{
    public function query(): Builder
    {
        $query=DB::table('contact_messages');$user=auth()->user();
        if(!$user)return $query->whereRaw('1=0');
        $access=app(AdminAccess::class);
        if($access->hasGlobal($user,'access.manage') && $access->workspaceProjectId($user)===null)return $query;
        $ids=$access->projectIds($user,'bookings.view');
        return $ids===null ? $query : $query->whereIn('contact_messages.project_id',$ids);
    }
}
