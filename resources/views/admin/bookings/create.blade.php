<x-admin.layout title="Add Booking">
    <div data-booking-editor data-store-url="{{ route('admin.bookings.store') }}" data-options-url="{{ route('admin.bookings.options') }}" data-layout-url="{{ route('admin.bookings.layout') }}">
        <a href="{{ route('admin.bookings.index') }}" class="mb-5 inline-block text-sm font-semibold underline">All bookings</a>
        <p hidden data-booking-error role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
        <form id="booking-create-form" data-booking-create method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-5">
            @csrf
            <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-3 sm:p-6">
                <div class="booking-select grid min-w-0 content-start gap-2">
                    <label for="booking-project" class="text-sm font-semibold">Project</label>
                    <select id="booking-project" name="project_id" required class="project-form-input">
                        <option value="">Choose project</option>
                        @foreach ($createProjects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach
                    </select>
                </div>
                <div class="booking-select grid min-w-0 content-start gap-2">
                    <label for="booking-member" class="text-sm font-semibold">Member</label>
                    <select id="booking-member" name="member_id" required disabled class="project-form-input"><option value="">Search name or member code</option></select>
                </div>
                <div class="booking-select grid min-w-0 content-start gap-2">
                    <label for="booking-building" class="text-sm font-semibold">Building / Land</label>
                    <select id="booking-building" disabled class="project-form-input"><option value="">Choose building or land</option></select>
                </div>
            </fieldset>
            <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
                <section aria-labelledby="booking-plan-title" class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 id="booking-plan-title" class="text-lg font-bold text-[#102b50]">Property plan</h2>
                        <div class="flex flex-wrap gap-3 text-xs text-slate-600">
                            <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-emerald-300 bg-emerald-50"></span>Available</span>
                            <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-amber-300 bg-amber-50"></span>Booked</span>
                            <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-slate-300 bg-slate-200"></span>Sold</span>
                            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-[#102b50]"></span>Selected</span>
                        </div>
                    </div>
                    <p data-plan-message role="status" class="mb-4 text-sm text-slate-600">Choose a project and building to view its flats.</p>
                    <div data-property-plan class="space-y-4"></div>
                </section>
                <aside class="space-y-5 xl:sticky xl:top-5">
                    <section aria-labelledby="property-info-title" class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 id="property-info-title" class="mb-3 text-lg font-bold">Property details</h2>
                        <p data-property-help class="text-sm text-slate-600">Hover, focus or tap a flat to see its details.</p>
                        <dl data-property-details class="grid grid-cols-2 gap-x-3 gap-y-2 text-sm"></dl>
                    </section>
                    <fieldset class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5">
                        <p data-selected-property role="status" class="text-sm font-semibold text-[#102b50]">No property selected</p>
                        <input type="hidden" name="property_id">
                        <div class="grid gap-1.5">
                            <label for="booking-price" class="text-sm font-semibold">Total agreed price (BDT)</label>
                            <input id="booking-price" name="agreed_price" type="number" min="0" max="99999999999999.99" step="0.01" required class="project-form-input">
                        </div>
                        <div class="grid gap-1.5">
                            <label for="booking-date" class="text-sm font-semibold">Booking date</label>
                            <input id="booking-date" name="booking_date" type="date" value="{{ now('Asia/Dhaka')->toDateString() }}" max="{{ now('Asia/Dhaka')->toDateString() }}" required class="project-form-input">
                        </div>
                        <x-primary-button disabled data-booking-submit>Confirm Booking</x-primary-button>
                        <a data-booking-leave href="{{ route('admin.bookings.index') }}" class="text-center text-sm font-semibold text-slate-600">Cancel</a>
                    </fieldset>
                </aside>
            </div>
        </form>
    </div>
</x-admin.layout>
