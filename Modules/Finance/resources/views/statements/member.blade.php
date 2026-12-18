<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach (['total' => 'Total agreed amount', 'paid' => 'Total paid', 'balance' => 'Balance', 'overdue' => 'Overdue installments'] as $key => $label)
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold text-[#102b50]">৳{{ number_format($statement['summary']->$key, 2) }}</p>
        </div>
    @endforeach
</div>
@foreach (['bookings' => 'Property bookings', 'agreements' => 'Sale agreements', 'installments' => 'Installments', 'payments' => 'Payments and receipts', 'shares' => 'Land shares and registration', 'allotments' => 'Allotted flats'] as $key => $title)
    <section aria-labelledby="member-{{ $key }}-title" class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 id="member-{{ $key }}-title" class="border-b border-slate-200 px-5 py-4 text-lg font-bold text-[#102b50]">{{ $title }}</h2>
        @if ($statement[$key]->isEmpty())
            <p class="p-5 text-sm text-slate-600">No {{ $key }} recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">{{ $title }}</caption>
                    <thead class="bg-slate-50 text-slate-600"><tr>
                        @foreach (match($key) {
                            'bookings' => ['Booking', 'Project', 'Property', 'Status', 'Agreed price', 'Booked'],
                            'agreements' => ['Agreement', 'Project', 'Property', 'Final agreed price', 'Agreement date'],
                            'installments' => ['Sale / Property', 'Installment', 'Due date', 'Amount', 'Paid', 'Remaining', 'Status'],
                            'payments' => ['Payment', 'Sale', 'Received', 'Method', 'Amount', 'Receipt / Status'],
                            'shares' => ['Agreement', 'Project', 'Property', 'Shares', 'Allocated', 'Deed', 'Registered', 'Registration office'],
                            'allotments' => ['Allotment', 'Agreement', 'Project', 'Flat', 'Allotted'],
                        } as $label)<th class="px-5 py-3 font-semibold whitespace-nowrap">{{ $label }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($statement[$key] as $row)
                            <tr class="whitespace-nowrap [&>td]:px-5 [&>td]:py-4">
                                @if ($key === 'shares')
                                    <td>{{ $row->sale_number }}</td><td>{{ $row->project_name }}</td><td>{{ $row->property_code }}</td><td>{{ $row->quantity }}</td>
                                    <td>{{ $row->allocated_on }}</td><td>{{ $row->deed_number ?: 'Not registered' }}</td><td>{{ $row->registered_on ?: '—' }}</td><td>{{ $row->registration_office ?: '—' }}</td>
                                @elseif ($key === 'allotments')
                                    <td>{{ $row->allotment_number }}</td><td>{{ $row->sale_number }}</td><td>{{ $row->project_name }}</td><td>{{ $row->property_code }}</td><td>{{ $row->allotted_on }}</td>
                                @elseif ($key === 'bookings')
                                    <td>{{ $row->booking_number }}</td><td>{{ $row->project_name }}</td>
                                    <td>{{ ucfirst($row->property_type) }} · {{ $row->property_code }}</td>
                                    <td>{{ ucfirst($row->status) }}</td><td>৳{{ number_format($row->agreed_price, 2) }}</td><td>{{ \Carbon\CarbonImmutable::parse($row->booked_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d') }}</td>
                                @elseif ($key === 'agreements')
                                    <td>{{ $row->sale_number }}</td><td>{{ $row->project_name }}</td><td>{{ $row->property_code }}</td>
                                    <td>৳{{ number_format($row->sale_price, 2) }}</td>
                                    <td>{{ \Carbon\CarbonImmutable::parse($row->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString() }}</td>
                                @elseif ($key === 'installments')
                                    <td>{{ $row->sale_number }} / {{ $row->property_code }}</td><td>{{ $row->installment_number }}</td>
                                    <td>{{ $row->due_date }}</td><td>৳{{ number_format($row->amount, 2) }}</td><td>৳{{ number_format($row->paid_amount, 2) }}</td>
                                    <td>৳{{ number_format($row->amount - $row->paid_amount, 2) }}</td>
                                    <td>{{ $row->installment_status }}</td>
                                @else
                                    <td>{{ $row->payment_number }}</td><td>{{ $row->sale_number }}</td><td>{{ $row->received_on }}</td>
                                    <td>{{ Str::headline($row->method) }}</td><td>৳{{ number_format($row->amount, 2) }}</td>
                                    <td>
                                        @if (isset($portalReceipt) && !empty($row->receipt_id))
                                            <a href="{{ route('member.receipt', $row->receipt_id) }}" target="_blank" rel="noopener" class="font-semibold underline" title="Open receipt in a new tab">{{ $row->receipt_number }}</a>
                                        @else {{ $row->receipt_number ?? '—' }} @endif
                                        <span class="{{ $row->reversal_id ? 'text-red-700' : 'text-emerald-700' }}">{{ $row->reversal_id ? 'Reversed / Void' : 'Received' }}</span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($statement[$key]->hasPages())<div class="p-5">{{ $statement[$key]->withQueryString()->links() }}</div>@endif
        @endif
    </section>
@endforeach
