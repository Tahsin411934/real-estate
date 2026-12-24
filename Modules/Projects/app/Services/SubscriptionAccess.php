<?php

namespace Modules\Projects\Services;

use Illuminate\Support\Facades\DB;

class SubscriptionAccess
{
    /** Ordinary unpaid invoices never block an active paid subscription. */
    public function blockedProjectIds(array $ids): array
    {
        if(!$ids) return [];
        $subscriptions=DB::table('project_subscriptions')->whereIn('project_id',$ids)->get();
        if($subscriptions->isEmpty()) return [];
        $today=today('Asia/Dhaka')->toDateString();
        $terms=DB::table('project_subscription_terms')->whereIn('subscription_id',$subscriptions->pluck('id'))->whereNull('cancelled_at')->where('starts_on','<=',$today)->orderByDesc('starts_on')->orderByDesc('id')->get()->unique('subscription_id')->keyBy('subscription_id');
        return $subscriptions->filter(function ($s) use ($terms,$today) {
            if($s->is_suspended) return true;
            if($s->free_demo_until && $today <= $s->free_demo_until) return false;
            $term=$terms->get($s->id) ?? $s;
            return $term->starts_on>$today || ($term->ends_on && $term->ends_on<=$today);
        })->pluck('project_id')->map(fn ($id)=>(int)$id)->all();
    }
}
