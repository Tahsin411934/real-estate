<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Sales\Services\PropertyBooking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class BookingController
{
    public function __construct(private AdminAccess $access) {}

    public function index(Request $request)
    {
        $projects = $this->scope(DB::table('projects'), $request, 'id')->orderBy('name')->get(['id', 'name']);
        $createProjects = $projects->filter(fn ($project) => $this->canManage($request, $project->id));
        $cancelledOnly = $request->routeIs('admin.bookings.cancellations');
        return view('sales::admin.bookings.index', compact('projects', 'createProjects', 'cancelledOnly'));
    }

    public function data(Request $request)
    {
        $query = $this->query($request)->select([
            'booking.*', 'project.name as project_name', 'property.code as property_code',
            'property.type as property_type', 'member.full_name as member_name', 'member.member_code',
        ]);
        $request->validate(['status' => ['nullable', Rule::in(['confirmed', 'cancelled', 'sold'])]]);
        if ($request->filled('status')) $query->where('booking.status', $request->input('status'));

        return DataTables::of($query)->editColumn('booked_at', fn ($row) =>
            CarbonImmutable::parse($row->booked_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d')
        )->addColumn('actions', fn ($row) => view('sales::admin.bookings.actions', [
            'booking' => $row, 'canCancel' => $row->status === 'confirmed' && $this->canManage($request, $row->project_id),
        ])->render())->rawColumns(['actions'])->toJson();
    }

    public function create(Request $request)
    {
        $createProjects = $this->scope(DB::table('projects'), $request, 'id')->orderBy('name')->get(['id', 'name'])
            ->filter(fn ($project) => $this->canManage($request, $project->id));
        abort_if($createProjects->isEmpty(), 403);
        return view('sales::admin.bookings.create', compact('createProjects'));
    }

    public function options(Request $request)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'property_search' => ['nullable', 'string', 'max:100'],
            'member_search' => ['nullable', 'string', 'max:100'],
        ]);
        abort_unless($this->canManage($request, $data['project_id']), 403);
        $properties = DB::table('properties')->where('project_id', $data['project_id'])->where('status', 'available');
        if (!empty($data['property_search'])) $properties->where('code', 'like', '%'.$data['property_search'].'%');
        $members = DB::table('member_profiles')->where('status', 'active');
        if (DB::table('project_subscriptions')->where('project_id',$data['project_id'])->exists()) $members->where('project_id',$data['project_id']);
        if (!empty($data['member_search'])) {
            $members->where(fn ($query) => $query->where('full_name', 'like', '%'.$data['member_search'].'%')
                ->orWhere('member_code', 'like', '%'.$data['member_search'].'%'));
        }
        return response()->json([
            'buildings' => DB::table('buildings')->where('project_id', $data['project_id'])->orderBy('name')->get(['id', 'code', 'name']),
            'properties' => $properties->orderBy('code')->limit(100)->get(['id', 'code', 'type', 'area_sqft', 'asking_price']),
            'members' => $members->orderBy('full_name')->limit(100)->get(['id', 'member_code', 'full_name']),
        ]);
    }

    public function layout(Request $request)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'building_id' => ['nullable', 'integer'],
        ]);
        abort_unless($this->canManage($request, $data['project_id']), 403);
        $query = DB::table('properties as property')->where('property.project_id', $data['project_id']);
        $floors = collect();
        if (!empty($data['building_id'])) {
            abort_unless(DB::table('buildings')->where('id', $data['building_id'])->where('project_id', $data['project_id'])->exists(), 404);
            $floors = DB::table('building_floors')->where('project_id', $data['project_id'])
                ->where('building_id', $data['building_id'])->orderByDesc('level')->get(['id', 'level', 'label']);
            $query->where('property.type', 'flat')->whereIn('property.building_floor_id', $floors->pluck('id'));
        } else {
            $query->where('property.type', 'land');
        }
        $booking = DB::table('property_bookings as booking')->join('member_profiles as member', 'member.id', '=', 'booking.customer_profile_id')
            ->whereColumn('booking.property_id', 'property.id')->whereIn('booking.status', ['confirmed', 'sold'])->orderByDesc('booking.id')->limit(1);
        $properties = $query->select('property.id', 'property.code', 'property.type', 'property.building_floor_id',
            'property.status', 'property.area_sqft', 'property.bedrooms', 'property.bathrooms', 'property.asking_price')
            ->selectSub((clone $booking)->select('member.full_name'), 'member_name')
            ->selectSub((clone $booking)->select('member.member_code'), 'member_code')
            ->selectSub((clone $booking)->select('booking.booking_number'), 'booking_number')
            ->selectSub((clone $booking)->leftJoin('users as actor', 'actor.id', '=', 'booking.booked_by_user_id')->select('actor.name'), 'booked_by')
            ->selectSub((clone $booking)->select('booking.agreed_price'), 'agreed_price')
            ->selectSub((clone $booking)->select('booking.booked_at'), 'booked_at')
            ->orderBy('property.code')->get();
        $properties->each(function ($property) {
            if ($property->booked_at) {
                $property->booked_at = CarbonImmutable::parse($property->booked_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d H:i');
            }
        });
        return response()->json(compact('floors', 'properties'));
    }

    public function store(Request $request, PropertyBooking $bookings)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'member_id' => ['required', 'integer'],
            'property_id' => ['required', 'integer'],
            'agreed_price' => ['required', 'numeric', 'min:0', 'max:99999999999999.99', 'decimal:0,2'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Dhaka')->toDateString()],
        ]);
        abort_unless($this->canManage($request, $data['project_id']), 403);
        try {
            $id = $bookings->confirm($data, $request->user()->id);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['property_id' => 'A booking already exists for this property. Reload available properties.']);
        }
        return response()->json(['id' => $id, 'message' => 'Booking confirmed.', 'redirect' => route('admin.bookings.show', $id)], 201);
    }

    public function show(int $booking, Request $request)
    {
        $booking = $this->query($request)->where('booking.id', $booking)->first([
            'booking.*', 'project.name as project_name', 'property.code as property_code',
            'property.type as property_type', 'member.full_name as member_name', 'member.member_code',
        ]);
        abort_if(!$booking, 404);
        $canCancel = $booking->status === 'confirmed' && $this->canManage($request, $booking->project_id);
        $bookedBy = $booking->booked_by_user_id ? DB::table('users')->where('id', $booking->booked_by_user_id)->value('name') : null;
        $cancelledBy = $booking->cancelled_by_user_id ? DB::table('users')->where('id', $booking->cancelled_by_user_id)->value('name') : null;
        return view('sales::admin.bookings.show', compact('booking', 'canCancel', 'bookedBy', 'cancelledBy'));
    }

    public function cancel(int $booking, Request $request, PropertyBooking $bookings)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $record = $this->query($request)->where('booking.id', $booking)->first(['booking.project_id']);
        abort_if(!$record, 404);
        abort_unless($this->canManage($request, $record->project_id), 403);
        $bookings->cancel($booking, $record->project_id, $data['reason'], $request->user()->id);
        return response()->json(['message' => 'Booking cancellation recorded.']);
    }

    private function query(Request $request): Builder
    {
        return $this->scope(DB::table('property_bookings as booking'), $request, 'booking.project_id')
            ->join('projects as project', 'project.id', '=', 'booking.project_id')
            ->join('properties as property', 'property.id', '=', 'booking.property_id')
            ->join('member_profiles as member', 'member.id', '=', 'booking.customer_profile_id');
    }

    private function scope(Builder $query, Request $request, string $column): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'bookings.view');
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    private function canManage(Request $request, int $project): bool
    {
        foreach (['bookings.view', 'bookings.manage'] as $permission) {
            $ids = $this->access->projectIds($request->user(), $permission);
            if ($ids !== null && !in_array($project, $ids, true)) return false;
        }
        return true;
    }
}
