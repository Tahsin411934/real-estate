<?php

namespace Modules\Sales\Services;
use Modules\Ownership\Services\UnitAllotment;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyBooking
{
    public function agreementVersion(object $booking, object $property): string
    {
        return hash('sha256', json_encode([
            $booking->id, $booking->project_id, $booking->property_id, $booking->customer_profile_id,
            $booking->status, (string) $booking->agreed_price, $booking->booked_at,
            $property->status, $property->code, $property->area_sqft, $property->updated_at,
        ], JSON_THROW_ON_ERROR));
    }

    public function convertToSale(int $id, int $project, array $data, int $actor): int
    {
        return DB::transaction(function () use ($id, $project, $data, $actor) {
            $reference = DB::table('property_bookings')->where('id', $id)->where('project_id', $project)->first();
            abort_if(!$reference, 404);
            $property = DB::table('properties')->where('id', $reference->property_id)->lockForUpdate()->first();
            $booking = DB::table('property_bookings')->where('id', $id)->lockForUpdate()->first();
            abort_unless($property && $property->status === 'booked' && $booking->status === 'confirmed', 409,
                'Only a confirmed booking with a reserved property can become an agreement.');
            abort_unless(hash_equals($this->agreementVersion($booking, $property), $data['version']), 409,
                'Booking information changed. Reload and review it before confirming.');
            abort_if(DB::table('property_sales')->where('booking_id', $id)->orWhere('property_id', $property->id)->exists(), 409,
                'An agreement already exists for this booking or property.');
            $this->changeStatus($property->id, 'booked', 'sold', $actor, 'Sale agreement confirmed');
            DB::table('property_bookings')->where('id', $id)->update(['status' => 'sold']);
            $sale = DB::table('property_sales')->insertGetId([
                'sale_number' => 'AGR-'.Str::upper((string) Str::ulid()), 'booking_id' => $id,
                'project_id' => $project, 'property_id' => $property->id, 'customer_profile_id' => $booking->customer_profile_id,
                'sale_price' => $data['sale_price'], 'recorded_by_user_id' => $actor,
                'sold_at' => CarbonImmutable::createFromFormat('!Y-m-d', $data['agreement_date'], 'Asia/Dhaka')->utc(),
            ]);
            DB::table('activity_logs')->insert([
                'actor_user_id' => $actor, 'project_id' => $project, 'action' => 'sale.agreement.created',
                'subject_type' => 'property_sale', 'subject_id' => $sale,
            ]);
            app(UnitAllotment::class)->ensure(DB::table('property_sales')->where('id', $sale)->first(), $property->type);
            return $sale;
        }, 3);
    }

    public function confirm(array $data, int $actor): int
    {
        return DB::transaction(function () use ($data, $actor) {
            $property = DB::table('properties')->where('id', $data['property_id'])
                ->where('project_id', $data['project_id'])->lockForUpdate()->first();
            if (!$property || $property->status !== 'available') {
                throw ValidationException::withMessages(['property_id' => 'This property is no longer available. Choose another property.']);
            }
            if (DB::table('property_bookings')->where('property_id', $property->id)->where('status', 'confirmed')->exists()) {
                throw ValidationException::withMessages(['property_id' => 'This property already has a confirmed booking.']);
            }
            $member = DB::table('member_profiles')->where('id', $data['member_id'])->lockForUpdate()->first();
            $tenantProject = DB::table('project_subscriptions')->where('project_id',$data['project_id'])->exists();
            if ($member && (($tenantProject && (int)$member->project_id !== (int)$data['project_id']) || ($member->project_id !== null && (int)$member->project_id !== (int)$data['project_id']))) {
                throw ValidationException::withMessages(['member_id'=>'Choose a member belonging to this project.']);
            }
            if (!$member || $member->status !== 'active') {
                throw ValidationException::withMessages(['member_id' => 'Choose an active member.']);
            }
            $this->changeStatus($property->id, 'available', 'booked', $actor, 'Booking confirmed');
            $id = DB::table('property_bookings')->insertGetId([
                'booking_number' => 'BKG-'.Str::upper((string) Str::ulid()),
                'project_id' => $property->project_id, 'property_id' => $property->id,
                'customer_profile_id' => $member->id, 'agreed_price' => $data['agreed_price'],
                'status' => 'confirmed', 'booked_by_user_id' => $actor,
                'booked_at' => CarbonImmutable::createFromFormat('!Y-m-d', $data['booking_date'], 'Asia/Dhaka')->utc(),
            ]);
            $this->audit($actor, $property->project_id, $id, 'booking.confirmed');
            return $id;
        }, 3);
    }

    public function cancel(int $id, int $project, string $reason, int $actor): void
    {
        DB::transaction(function () use ($id, $project, $reason, $actor) {
            $reference = DB::table('property_bookings')->where('id', $id)->where('project_id', $project)->first();
            abort_if(!$reference, 404);
            // Keep the property -> booking lock order used by the SQL sale procedures.
            $property = DB::table('properties')->where('id', $reference->property_id)->lockForUpdate()->first();
            $booking = DB::table('property_bookings')->where('id', $id)->lockForUpdate()->first();
            if ($booking->status === 'cancelled') return;
            if ($booking->status !== 'confirmed' || !$property || $property->status !== 'booked') {
                throw ValidationException::withMessages(['reason' => 'Only a confirmed booking with a booked property can be cancelled.']);
            }
            $this->changeStatus($property->id, 'booked', 'available', $actor, 'Booking cancelled');
            DB::table('property_bookings')->where('id', $id)->update([
                'status' => 'cancelled', 'cancelled_by_user_id' => $actor,
                'cancelled_at' => now()->utc(), 'cancellation_reason' => $reason,
            ]);
            $this->audit($actor, $project, $id, 'booking.cancelled');
        }, 3);
    }

    private function changeStatus(int $property, string $from, string $to, int $actor, string $reason): void
    {
        $lastHistory = DB::table('property_status_histories')->where('property_id', $property)->max('id') ?? 0;
        $changed = DB::table('properties')->where('id', $property)->where('status', $from)->update([
            'status' => $to, 'status_changed_by_user_id' => $actor,
            'status_change_reason' => $reason, 'updated_at' => now()->utc(),
        ]);
        abort_unless($changed === 1, 409, 'Property availability changed. Reload before trying again.');
        // Imported SQL installations already write this history through a trigger.
        if (!DB::table('property_status_histories')->where('property_id', $property)->where('id', '>', $lastHistory)->exists()) {
            DB::table('property_status_histories')->insert([
                'property_id' => $property, 'from_status' => $from, 'to_status' => $to,
                'changed_by_user_id' => $actor, 'reason' => $reason,
            ]);
        }
    }

    private function audit(int $actor, int $project, int $booking, string $action): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $actor, 'project_id' => $project, 'action' => $action,
            'subject_type' => 'property_booking', 'subject_id' => $booking,
        ]);
    }
}
