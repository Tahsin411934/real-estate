@props(['label','value','hint'=>null,'icon'=>'chart-simple','tone'=>'navy'])
@php($color=match($tone){'green'=>'bg-emerald-50 text-emerald-600','red'=>'bg-rose-50 text-rose-600','amber'=>'bg-amber-50 text-amber-600',default=>'bg-slate-100 text-[#102b50]'})
@php($valueColor=match($tone){'green'=>'text-emerald-700','red'=>'text-rose-600',default=>'text-[#102b50]'})
<article {{ $attributes->class('min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm') }}>
    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="text-xs font-semibold leading-5 text-slate-500">{{ $label }}</h2><p class="mt-3 break-words text-[clamp(1.25rem,2vw,1.65rem)] font-extrabold tracking-tight {{ $valueColor }}">{{ $value }}</p></div><span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl {{ $color }}"><i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i></span></div>
    {{ $slot }}
    @if($hint)<p class="mt-3 text-[11px] leading-5 text-slate-500">{{ $hint }}</p>@endif
</article>
