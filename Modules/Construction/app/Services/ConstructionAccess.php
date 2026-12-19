<?php

namespace Modules\Construction\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;

class ConstructionAccess
{
    public function __construct(private AdminAccess $access) {}

    public function allows(User $user, int $project, string $action = 'view'): bool
    {
        $ids = $this->access->projectIds($user, 'construction.'.$action);
        return $ids === null || in_array($project, $ids, true);
    }

    public function authorize(User $user, int $project, string $action = 'view'): void
    {
        abort_unless($this->allows($user, $project) && $this->allows($user, $project, $action), 403);
        abort_unless(DB::table('projects')->where('id', $project)->exists(), 404);
    }

    public function scope(Builder $query, User $user, string $column = 'project_id', string $action = 'view'): Builder
    {
        foreach (array_unique(['view', $action]) as $permission) {
            $ids = $this->access->projectIds($user, 'construction.'.$permission);
            if ($ids !== null) $query->whereIn($column, $ids);
        }
        return $query;
    }

    public function memberProjectIds(User $user): Collection
    {
        abort_unless($user->account_active && $user->member_portal_status === 'active' && $user->email_verified_at, 403);
        $member = DB::table('member_profiles')->where('user_id', $user->id)->where('status', 'active')->value('id');
        abort_unless($member, 403, 'An active member profile is required.');
        $bookings = DB::table('property_bookings')->where('customer_profile_id', $member)->where('status', 'confirmed')->select('project_id');
        return $bookings->union(DB::table('property_sales')->where('customer_profile_id', $member)->select('project_id'))
            ->pluck('project_id')->map(fn ($id) => (int) $id)->unique()->values();
    }
}
