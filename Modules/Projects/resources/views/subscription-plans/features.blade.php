@if(count($features))
    <ul class="list-disc space-y-1 pl-4 text-sm leading-relaxed">@foreach($features as $feature)<li class="max-w-80 break-words">{{ $feature }}</li>@endforeach</ul>
@else
    <span class="text-slate-500">No features specified</span>
@endif
