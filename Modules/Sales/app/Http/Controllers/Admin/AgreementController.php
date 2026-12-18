<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Sales\Services\PropertyBooking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class AgreementController
{
    public function __construct(private AdminAccess $access) {}

    public function index()
    {
        return view('sales::admin.agreements.index');
    }

    public function data(Request $request)
    {
        return DataTables::of($this->query($request))->editColumn('sold_at', fn ($row) =>
            CarbonImmutable::parse($row->sold_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d')
        )->addColumn('actions', fn ($row) => view('sales::admin.agreements.actions', ['agreement' => $row])->render())
            ->rawColumns(['actions'])->toJson();
    }

    public function create(int $booking, Request $request, PropertyBooking $workflow)
    {
        $booking = $this->booking($booking, $request);
        abort_unless($this->canManage($request, $booking->project_id), 403);
        $property = DB::table('properties')->leftJoin('building_floors as floor', 'floor.id', '=', 'properties.building_floor_id')
            ->leftJoin('buildings as building', 'building.id', '=', 'floor.building_id')->where('properties.id', $booking->property_id)
            ->first(['properties.*', 'floor.label as floor_label', 'building.name as building_name']);
        abort_unless($booking->status === 'confirmed' && $property->status === 'booked', 409, 'Only confirmed bookings can create an agreement.');
        $version = $workflow->agreementVersion($booking, $property);
        return view('sales::admin.agreements.create', compact('booking', 'property', 'version'));
    }

    public function store(int $booking, Request $request, PropertyBooking $workflow)
    {
        $reference = $this->booking($booking, $request);
        abort_unless($this->canManage($request, $reference->project_id), 403);
        $data = $request->validate([
            'sale_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999999.99'],
            'agreement_date' => ['required', 'date_format:Y-m-d',
                'after_or_equal:'.CarbonImmutable::parse($reference->booked_at, 'UTC')->timezone('Asia/Dhaka')->toDateString(),
                'before_or_equal:'.now('Asia/Dhaka')->toDateString()],
            'version' => ['required', 'string', 'size:64'],
        ]);
        try {
            $id = $workflow->convertToSale($booking, $reference->project_id, $data, $request->user()->id);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'An agreement already exists. Reload the booking to view its current status.');
        }
        return response()->json(['id' => $id, 'redirect' => route('admin.agreements.show', $id)], 201);
    }

    public function show(int $agreement, Request $request)
    {
        $agreement = $this->query($request)->where('sale.id', $agreement)->first();
        abort_if(!$agreement, 404);
        $allotment = DB::table('unit_allotments')->where('sale_id', $agreement->id)->first();
        return view('sales::admin.agreements.show', compact('agreement', 'allotment'));
    }

    private function query(Request $request): Builder
    {
        return $this->scope(DB::table('property_sales as sale'), $request, 'sale.project_id')
            ->join('property_bookings as booking', 'booking.id', '=', 'sale.booking_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->leftJoin('building_floors as floor', 'floor.id', '=', 'property.building_floor_id')
            ->leftJoin('buildings as building', 'building.id', '=', 'floor.building_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->join('member_profiles as member', 'member.id', '=', 'sale.customer_profile_id')
            ->leftJoin('users as actor', 'actor.id', '=', 'sale.recorded_by_user_id')
            ->select('sale.*', 'booking.booking_number', 'booking.agreed_price as booking_price',
                'property.code as property_code', 'property.type as property_type', 'property.area_sqft',
                'project.name as project_name', 'member.full_name as member_name', 'member.member_code', 'actor.name as actor_name',
                'floor.label as floor_label', 'building.name as building_name');
    }

    private function booking(int $id, Request $request): object
    {
        $booking = $this->scope(DB::table('property_bookings as booking'), $request, 'booking.project_id')
            ->join('projects as project', 'project.id', '=', 'booking.project_id')
            ->join('member_profiles as member', 'member.id', '=', 'booking.customer_profile_id')
            ->where('booking.id', $id)->first(['booking.*', 'project.name as project_name', 'member.full_name as member_name', 'member.member_code']);
        abort_if(!$booking, 404);
        return $booking;
    }

    private function scope(Builder $query, Request $request, string $column): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'sales.view');
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    private function canManage(Request $request, int $project): bool
    {
        $ids = $this->access->projectIds($request->user(), 'sales.manage');
        return $ids === null || in_array($project, $ids, true);
    }
}
