<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Member Ledger | BuildSelf</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-white font-sans text-slate-900">
    <main class="mx-auto max-w-6xl p-5 print:max-w-none print:p-0">
        <div class="mb-5 flex justify-between gap-4 print:hidden"><a href="{{ route('admin.ledger.index', $filters) }}" class="text-sm font-semibold underline">Back to ledger</a><x-primary-button type="button" data-print-receipt>Print Ledger</x-primary-button></div>
        <h1 class="text-2xl font-bold text-[#102b50]">BuildSelf · Member Ledger</h1>
        <p class="mt-3 font-semibold">{{ $member->full_name }} · {{ $member->member_code }}</p>
        <p class="my-3 text-sm">Period · {{ $filters['from'] ?? 'Beginning' }} — {{ $filters['to'] ?? 'Latest' }}</p>
        <p class="mb-5 text-sm font-bold">Opening balance · ৳{{ number_format($summary->opening, 2) }}</p>
        <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full text-left text-xs">
                <caption class="sr-only">Full ledger transactions</caption>
                <thead class="border-y border-slate-300"><tr>@foreach (['Date', 'Type', 'Reference', 'Agreement', 'Project / Property', 'Debit', 'Credit', 'Balance'] as $label)<th class="p-2">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-b border-slate-200 break-inside-avoid [&>td]:p-2">
                            <td>{{ $row->entry_date }}</td><td>{{ ucfirst($row->entry_type) }}</td><td>{{ $row->reference_number }}</td><td>{{ $row->sale_number }}</td>
                            <td>{{ $row->project_name }} / {{ $row->property_code }}</td>
                            <td>{{ number_format($row->debit, 2) }}</td><td>{{ number_format($row->credit, 2) }}</td><td>{{ number_format($row->running_balance, 2) }}</td>
                        </tr>
                    @empty<tr><td colspan="8" class="p-4">No transactions in this period.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-5 text-sm font-bold">Closing balance · ৳{{ number_format($summary->closing, 2) }}</p>
    </main>
</body>
</html>
