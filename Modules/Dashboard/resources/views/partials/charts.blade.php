@php($colors=['#102b50','#7c3aed','#059669','#d97706','#0284c7','#e11d48','#64748b'])
<section class="mb-6 grid min-w-0 gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]" aria-label="Financial charts">
    <figure class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <figcaption><h2 class="font-bold text-[#102b50]">খাতভিত্তিক খরচ বিভাজন</h2><p class="mt-1 text-xs text-slate-500">Expense breakdown · hover for amount and percentage</p></figcaption>
        @if($finance['expense']>0)
            <svg viewBox="0 0 240 240" class="mx-auto my-4 block w-full max-w-60" role="img" aria-label="Expense breakdown by category">
                <circle cx="120" cy="120" r="84" fill="none" stroke="#f1f5f9" stroke-width="28" />
                @php($offset=0)
                @foreach($finance['heads'] as $head)
                    @php($share=$head->amount/$finance['expense']*100)
                    <circle cx="120" cy="120" r="84" fill="none" pathLength="100" stroke="{{ $colors[$loop->index%count($colors)] }}" stroke-width="28" stroke-dasharray="{{ $share }} {{ 100-$share }}" stroke-dashoffset="{{ -$offset }}" transform="rotate(-90 120 120)" tabindex="0" role="img" aria-label="{{ \Modules\Finance\Services\ProjectCashLedger::HEADS[$head->category] ?? $head->category }}: {{ $money((int)$head->amount) }}, {{ round($share,1) }}%"><title>{{ \Modules\Finance\Services\ProjectCashLedger::HEADS[$head->category] ?? $head->category }} · {{ $money((int)$head->amount) }} · {{ round($share,1) }}%</title></circle>
                    @php($offset+=$share)
                @endforeach
                <text x="120" y="116" text-anchor="middle" fill="#64748b" font-size="12">মোট খরচ</text><text x="120" y="139" text-anchor="middle" fill="#102b50" font-size="14" font-weight="700">{{ $money($finance['expense']) }}</text>
            </svg>
            <ul class="space-y-2">@foreach($finance['heads'] as $head)<li class="flex items-start justify-between gap-3 text-xs"><span class="flex items-start gap-2"><span class="mt-1 size-2 shrink-0 rounded-full" style="background:{{ $colors[$loop->index%count($colors)] }}"></span>{{ \Modules\Finance\Services\ProjectCashLedger::HEADS[$head->category] ?? $head->category }}</span><span class="shrink-0 font-semibold text-slate-600">{{ round($head->amount/$finance['expense']*100,1) }}%</span></li>@endforeach</ul>
        @else
            <div class="grid min-h-70 place-items-center text-center text-sm text-slate-400"><div><i class="fa-solid fa-chart-pie mb-4 block text-4xl text-slate-200" aria-hidden="true"></i>No project expenses recorded yet.</div></div>
        @endif
    </figure>
    <figure class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <figcaption class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="font-bold text-[#102b50]">মাসিক জমা ও খরচের তুলনা</h2><p class="mt-1 text-xs text-slate-500">Last six months · BDT · Asia/Dhaka</p></div><div class="flex gap-4 text-xs"><span class="text-emerald-600">● জমা</span><span class="text-rose-600">● খরচ</span></div></figcaption>
        @php($maximum=max(100,...array_column($finance['months'],'income'),...array_column($finance['months'],'expense')))
        <div class="mt-6 overflow-x-auto"><svg viewBox="0 0 660 300" class="min-w-120 w-full" role="img" aria-label="Monthly income versus expense chart">
            @for($i=0;$i<=4;$i++)<line x1="105" x2="645" y1="{{ 240-$i*50 }}" y2="{{ 240-$i*50 }}" stroke="#e2e8f0"/><text x="94" y="{{ 244-$i*50 }}" text-anchor="end" fill="#94a3b8" font-size="10">{{ $money((int)round($maximum*$i/4)) }}</text>@endfor
            @foreach($finance['months'] as $month)
                @php($x=125+$loop->index*86)
                @foreach(['income'=>'#10b981','expense'=>'#f43f5e'] as $type=>$color)
                    @php($height=$month[$type]/$maximum*200)
                    <rect x="{{ $x+($type==='expense' ? 26 : 0) }}" y="{{ 240-$height }}" width="22" height="{{ $height }}" rx="4" fill="{{ $color }}" tabindex="0" role="img" aria-label="{{ $month['label'] }} {{ $type }} {{ $money($month[$type]) }}"><title>{{ $month['label'] }} · {{ $type==='income' ? 'জমা' : 'খরচ' }} · {{ $money($month[$type]) }}</title></rect>
                @endforeach
                <text x="{{ $x+24 }}" y="267" text-anchor="middle" fill="#64748b" font-size="11">{{ $month['label'] }}</text>
            @endforeach
        </svg></div>
        @if(!array_sum(array_column($finance['months'],'income')) && !array_sum(array_column($finance['months'],'expense')))<p class="text-center text-xs text-slate-400">No transactions in this period.</p>@endif
    </figure>
</section>
