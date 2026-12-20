<?php
namespace Modules\Members\Services;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Services\AdminAccess;
class MemberVisibility {
    public function query(): \Illuminate\Database\Query\Builder
    {
        $ids=app(AdminAccess::class)->projectIds(auth()->user(),'members.view');
        $query=DB::table('member_profiles');
        return $ids===null ? $query : $query->whereIn('member_profiles.project_id',$ids);
    }
}
