<x-admin.layout :title="$booking->booking_number">
    <div data-booking-editor data-booking-refresh>
        <a href="{{ route('admin.bookings.index') }}" class="mb-5 inline-block text-sm font-semibold underline">All bookings</a>
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 class="text-xl font-bold">Booking details</h2>
                @include('sales::admin.bookings.actions')
            </div>
            @if ($booking->status === 'confirmed')
                @can('create-agreement', $booking->project_id)
                    <x-primary-button class="mb-5" :href="route('admin.agreements.create', $booking->id)">Create Agreement</x-primary-button>
                @endcan
            @endif
            <dl class="grid gap-3 text-sm sm:grid-cols-[180px_1fr]">
                @foreach ([
                    'Reference' => $booking->booking_number, 'Member' => $booking->member_name.' · '.$booking->member_code,
                    'Project' => $booking->project_name, 'Property' => ucfirst($booking->property_type).' · '.$booking->property_code,
                    'Total agreed price' => '৳'.number_format($booking->agreed_price, 2), 'Status' => ucfirst($booking->status),
                    'Booked on' => \Carbon\CarbonImmutable::parse($booking->booked_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d'),
                    'Recorded by' => $bookedBy ?: '—',
                ] as $label => $value)<dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
            </dl>
        </section>
        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-xl font-bold">Booking history</h2>
            <p class="text-sm">Confirmed · {{ \Carbon\CarbonImmutable::parse($booking->booked_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d') }} · {{ $bookedBy ?: 'Office' }}</p>
            @if ($booking->status === 'cancelled')
                <p class="mt-3 text-sm">Cancelled · {{ \Carbon\CarbonImmutable::parse($booking->cancelled_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d H:i') }} · {{ $cancelledBy ?: 'Office' }}</p>
                <p class="mt-2 rounded-lg bg-slate-50 p-3 text-sm">{{ $booking->cancellation_reason }}</p>
            @elseif ($booking->status === 'sold')
                <p class="mt-3 text-sm">Converted to sale</p>
            @endif
        </section>
        @include('sales::admin.bookings.cancel-drawer')
    </div>
</x-admin.layout>
