<x-admin.layout title="Installment Schedule">
    <div data-installment-editor data-price="{{ $sale->sale_price }}" data-editable="{{ $editable ? '1' : '0' }}" data-today="{{ now('Asia/Dhaka')->toDateString() }}"
         data-version="{{ $version }}" data-preview-url="{{ route('admin.installments.preview', $sale->id) }}"
         data-save-url="{{ route('admin.installments.store', $sale->id) }}" class="max-w-5xl space-y-5">
        <script type="application/json" data-installment-initial>@json($rows)</script>
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-xl font-bold">{{ $sale->sale_number }}</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-[180px_1fr]">
                @foreach (['Member' => $sale->member_name, 'Project' => $sale->project_name, 'Property' => $sale->property_code, 'Agreement total' => '৳'.number_format($sale->sale_price, 2)] as $label => $value)
                    <dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>
                @endforeach
            </dl>
        </section>
        <p hidden data-installment-error role="alert" tabindex="-1" class="rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
        @if ($editable)
            <form data-installment-generator class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-lg font-bold">Generate schedule</h2>
                <fieldset class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['down_payment', 'Down payment (BDT)', 'number', '0'],
                        ['down_payment_date', 'Down payment due date', 'date', now('Asia/Dhaka')->toDateString()],
                        ['count', 'Number of remaining installments', 'number', '12'],
                        ['first_due_date', 'First installment due date', 'date', now('Asia/Dhaka')->addMonthNoOverflow()->toDateString()],
                    ] as [$name, $label, $type, $value])
                        <div class="grid content-start gap-1.5">
                            <label for="schedule-{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
                            <input id="schedule-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" class="project-form-input"
                                @if ($name === 'down_payment') min="0" step="0.01" @endif
                                @if ($name === 'count') min="1" max="360" step="1" @endif>
                        </div>
                    @endforeach
                    <div class="grid content-start gap-1.5">
                        <label for="schedule-interval" class="text-sm font-semibold">Interval</label>
                        <select id="schedule-interval" name="interval_months" class="project-form-input">
                            <option value="1">Monthly</option><option value="3">Every 3 months</option>
                            <option value="6">Every 6 months</option><option value="12">Yearly</option>
                        </select>
                    </div>
                </fieldset>
                <p class="my-4 text-sm text-slate-600">Down payment is a scheduled amount. Payments are recorded separately. Generating replaces the current preview.</p>
                <x-primary-button data-installment-generate>Generate Preview</x-primary-button>
            </form>
        @else
            <p class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">This schedule is read-only. Changes require management permission and a schedule with no payment history.</p>
        @endif
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 p-5 text-lg font-bold">Installment preview</h2>
            <form data-installment-save>
                <fieldset>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Scheduled installments</caption>
                            <thead class="bg-slate-50 text-slate-600"><tr>
                                @foreach (['Installment', 'Due date', 'Amount (BDT)', 'Paid (BDT)', 'Status'] as $label)<th class="px-4 py-3 font-semibold">{{ $label }}</th>@endforeach
                            </tr></thead>
                            <tbody data-installment-rows class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </fieldset>
                <p data-installment-empty class="p-5 text-sm text-slate-600">Generate a schedule to preview installments.</p>
                <dl class="grid gap-4 border-t border-slate-200 p-5 sm:grid-cols-3">
                    @foreach (['total' => 'Agreement total', 'scheduled' => 'Scheduled total', 'difference' => 'Difference'] as $key => $label)
                        <div><dt class="text-sm text-slate-600">{{ $label }}</dt><dd data-schedule-{{ $key }} class="mt-1 text-lg font-bold">৳0.00</dd></div>
                    @endforeach
                </dl>
                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 p-5">
                    @can('view-payments')<a href="{{ route('admin.payments.create', ['sale' => $sale->id]) }}" class="inline-flex items-center px-4 text-sm font-semibold underline">Record Payment</a>@endcan
                    <a href="{{ route('admin.installments.index') }}" data-installment-leave class="inline-flex items-center px-4 text-sm font-semibold">All schedules</a>
                    @if ($editable)<x-primary-button disabled data-installment-submit>Save Schedule</x-primary-button>@endif
                </div>
            </form>
        </section>
    </div>
</x-admin.layout>
