<x-admin.layout title="Create Agreement">
    <div class="max-w-4xl">
        <a href="{{ route('admin.bookings.show', $booking->id) }}" class="mb-5 inline-block text-sm font-semibold underline">Back to booking</a>
        <section class="mb-5 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-xl font-bold">Review booking</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-[180px_1fr]">
                @foreach ([
                    'Booking' => $booking->booking_number, 'Member' => $booking->member_name.' · '.$booking->member_code,
                    'Project' => $booking->project_name, 'Building / Floor' => implode(' / ', array_filter([$property->building_name, $property->floor_label])) ?: '—',
                    'Property' => ucfirst($property->type).' · '.$property->code,
                    'Area' => $property->area_sqft.' sq ft', 'Booking price' => '৳'.number_format($booking->agreed_price, 2),
                ] as $label => $value)<dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
            </dl>
        </section>
        <form data-agreement-form action="{{ route('admin.agreements.store', $booking->id) }}" method="POST" class="rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            <input type="hidden" name="version" value="{{ $version }}">
            <p hidden data-agreement-error role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
            <fieldset class="grid gap-5 sm:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <label for="agreement-price" class="text-sm font-semibold">Final agreed price (BDT)</label>
                    <input id="agreement-price" name="sale_price" type="number" required min="0" max="99999999999999.99" step="0.01" value="{{ $booking->agreed_price }}" class="project-form-input">
                </div>
                <div class="grid content-start gap-1.5">
                    <label for="agreement-date" class="text-sm font-semibold">Agreement date</label>
                    <input id="agreement-date" name="agreement_date" type="date" required value="{{ now('Asia/Dhaka')->toDateString() }}"
                        min="{{ \Carbon\CarbonImmutable::parse($booking->booked_at, 'UTC')->timezone('Asia/Dhaka')->toDateString() }}"
                        max="{{ now('Asia/Dhaka')->toDateString() }}" class="project-form-input">
                </div>
                <div class="rounded-lg bg-slate-50 p-4 sm:col-span-2">
                    <p class="text-sm font-semibold text-slate-600">Agreement total</p>
                    <output data-agreement-total class="mt-2 block text-2xl font-bold text-[#102b50]">৳{{ number_format($booking->agreed_price, 2) }}</output>
                    <p class="mt-2 text-sm text-slate-600">Confirming creates the agreement and marks this booking and property as Sold.</p>
                    @if($property->type === 'flat')
                        <p class="mt-2 text-sm text-slate-600">The flat will be allotted to this member automatically on the agreement date.</p>
                    @endif
                </div>
            </fieldset>
            <div class="mt-6 flex justify-end gap-3">
                <a data-agreement-cancel href="{{ route('admin.bookings.show', $booking->id) }}" class="inline-flex items-center px-4 text-sm font-semibold">Cancel</a>
                <x-primary-button data-agreement-submit>Confirm Agreement</x-primary-button>
            </div>
        </form>
    </div>
</x-admin.layout>
