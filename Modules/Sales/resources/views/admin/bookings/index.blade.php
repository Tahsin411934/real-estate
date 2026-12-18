<x-admin.layout :title="$cancelledOnly ? 'Booking Cancellations' : 'Bookings'" loading-table="bookings-table">
    <div data-booking-editor data-store-url="{{ route('admin.bookings.store') }}" data-options-url="{{ route('admin.bookings.options') }}">
        <p hidden data-booking-notice role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <x-admin.data-table id="bookings-table" :title="$cancelledOnly ? 'Cancelled bookings' : 'Property bookings'"
            :source="route('admin.bookings.data', $cancelledOnly ? ['status' => 'cancelled'] : [])" :export-buttons="true" :order="[[6, 'desc']]"
            :columns="[
                ['label' => 'Reference', 'data' => 'booking_number', 'name' => 'booking.booking_number'],
                ['label' => 'Member', 'data' => 'member_name', 'name' => 'member.full_name'],
                ['label' => 'Project', 'data' => 'project_name', 'name' => 'project.name'],
                ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
                ['label' => 'Agreed price (BDT)', 'data' => 'agreed_price', 'name' => 'booking.agreed_price'],
                ['label' => 'Status', 'data' => 'status', 'name' => 'booking.status'],
                ['label' => 'Booked on', 'data' => 'booked_at', 'name' => 'booking.booked_at'],
                ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'width' => '110px', 'className' => 'no-export whitespace-nowrap'],
            ]">
            <x-slot:actions>
                @if (!$cancelledOnly && $createProjects->isNotEmpty())
                    <x-primary-button :href="route('admin.bookings.create')">Add Booking</x-primary-button>
                @endif
            </x-slot:actions>
            <x-slot:filters>
                @if (!$cancelledOnly)
                    <label class="flex items-center gap-2 text-sm font-semibold">Status
                        <select data-booking-filter data-source="{{ route('admin.bookings.data') }}" class="rounded-lg border-slate-300 text-sm">
                            <option value="">All bookings</option><option value="confirmed">Confirmed</option>
                            <option value="cancelled">Cancelled</option><option value="sold">Sold</option>
                        </select>
                    </label>
                @endif
            </x-slot:filters>
        </x-admin.data-table>
        @include('sales::admin.bookings.cancel-drawer')
    </div>
</x-admin.layout>
