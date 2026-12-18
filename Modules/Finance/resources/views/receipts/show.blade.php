<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receipt->receipt_number }} | BuildSelf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 font-sans text-slate-900 print:bg-white">
    <main class="mx-auto max-w-3xl p-4 sm:p-8 print:max-w-none print:p-0">
        <div class="mb-5 flex items-center justify-between gap-3 print:hidden">
            <a href="{{ $backUrl }}" class="text-sm font-semibold underline">Back</a>
            <x-primary-button type="button" data-print-receipt>Print Receipt</x-primary-button>
        </div>
        <x-finance::money-receipt :receipt="$receipt" />
    </main>
</body>
</html>
