<x-admin.layout :title="$agreement->sale_number">
    <a href="{{ route('admin.agreements.index') }}" class="mb-5 inline-block text-sm font-semibold underline">All agreements</a>
    <section class="max-w-4xl rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="mb-5 text-xl font-bold">Agreement details</h2>
        <dl class="grid gap-3 text-sm sm:grid-cols-[180px_1fr]">
            @foreach ([
                'Agreement' => $agreement->sale_number, 'Booking' => $agreement->booking_number,
                'Member' => $agreement->member_name.' · '.$agreement->member_code,
                'Project' => $agreement->project_name, 'Building / Floor' => implode(' / ', array_filter([$agreement->building_name, $agreement->floor_label])) ?: '—',
                'Property' => ucfirst($agreement->property_type).' · '.$agreement->property_code,
                'Area' => $agreement->area_sqft.' sq ft',
                'Booking price' => '৳'.number_format($agreement->booking_price, 2),
                'Final agreed price' => '৳'.number_format($agreement->sale_price, 2),
                'Agreement date' => \Carbon\CarbonImmutable::parse($agreement->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString(),
                'Recorded by' => $agreement->actor_name ?: '—', 'Status' => 'Sold',
            ] as $label => $value)<dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
        </dl>
        @if($allotment)
            <div class="mt-5 rounded-lg border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-900">
                <p class="font-bold">Flat allotted</p>
                <p class="mt-1">{{ $allotment->allotment_number }} · {{ $allotment->allotted_on }}</p>
            </div>
        @endif
        <div class="mt-6 flex flex-wrap gap-4 border-t border-slate-200 pt-5">
            @can('view-ownership')
                <x-primary-button :href="route('admin.ownership.index', ['kind' => 'shares', 'project' => $agreement->project_id, 'sale' => $agreement->id])">Land Share Registry</x-primary-button>
                @if($agreement->property_type === 'flat')
                    <x-primary-button :href="route('admin.ownership.index', ['kind' => 'allotments', 'project' => $agreement->project_id])">View Unit Allotments</x-primary-button>
                @endif
            @endcan
            @can('view-payments')<x-primary-button :href="route('admin.payments.create', ['sale' => $agreement->id])">Record Payment</x-primary-button>@endcan
            @can('view-installments')
                <x-primary-button :href="route('admin.installments.edit', $agreement->id)">Installment Schedule</x-primary-button>
            @endcan
            <a href="{{ route('admin.bookings.show', $agreement->booking_id) }}" class="text-sm font-semibold underline">View booking</a>
            @can('view-members')<a href="{{ route('admin.members.show', $agreement->customer_profile_id) }}" class="text-sm font-semibold underline">View member statement</a>@endcan
        </div>
    </section>
</x-admin.layout>
