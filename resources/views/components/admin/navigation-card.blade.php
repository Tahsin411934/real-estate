@props(['label','href'=>null,'description'=>null,'planned'=>false,'icon'=>'building'])
@php($tag=$href ? 'a' : 'article')
@php($symbol=match($icon){'box'=>'boxes-stacked','wallet'=>'wallet','chart'=>'chart-simple','users'=>'users','calendar'=>'calendar-days','shield'=>'shield-halved',default=>'building'})
<{{ $tag }} @if($href) href="{{ $href }}" @endif @class(['min-w-0 rounded-xl border border-slate-200 bg-white p-5','transition-colors hover:border-amber-400'=>$href])>
    <div class="flex items-start justify-between gap-3"><span class="grid size-10 place-items-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-{{ $symbol }}" aria-hidden="true"></i></span>@if($planned)<span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500">Coming soon</span>@else<span aria-hidden="true" class="text-slate-400">&rarr;</span>@endif</div>
    <h2 class="mt-4 text-sm font-bold text-[#102b50]">{{ $label }}</h2>
    @if($description)<p class="mt-2 text-sm leading-6 text-slate-500">{{ $description }}</p>@endif
</{{ $tag }}>
