@props(['active' => false, 'activeLabel' => 'Active', 'inactiveLabel' => 'Inactive'])

<span {{ $attributes->class([
    'admin-status-badge inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold whitespace-nowrap',
    'border-emerald-200 bg-emerald-50 text-emerald-800' => (bool) $active,
    'border-slate-200 bg-slate-100 text-slate-600' => !(bool) $active,
]) }}>
    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-current"></span>
    {{ $active ? $activeLabel : $inactiveLabel }}
</span>
