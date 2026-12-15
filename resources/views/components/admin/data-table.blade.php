@props([
    'id',
    'title',
    'source',
    'columns',
    'order' => [[0, 'asc']],
    'scrollHeight' => null,
    'exportButtons' => false,
])

<section data-admin-table-region aria-labelledby="{{ $id }}-title"
         {{ $attributes->class('admin-data-table min-h-48 min-w-0 rounded-xl border border-slate-200 bg-white shadow-sm') }}>
    <header class="flex flex-wrap items-center justify-between gap-3 rounded-t-xl border-b border-slate-200 bg-slate-50 px-4 py-4 sm:px-6">
        <h2 id="{{ $id }}-title" class="text-base font-bold text-[#102b50]">{{ $title }}</h2>
        {{ $actions ?? '' }}
        {{ $filters ?? '' }}
    </header>

    <div class="relative p-3 sm:p-6">
        <div hidden data-load-error class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <span role="alert" data-load-error-message></span>
            <button type="button" data-table-retry class="ms-1 cursor-pointer font-semibold underline">Retry</button>
        </div>
        @if ($exportButtons)
            <p hidden data-export-error role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"></p>
        @endif
        <div data-load-content>
            <table id="{{ $id }}" class="w-full text-sm" data-admin-table data-source="{{ $source }}"
                   @if ($exportButtons) data-export-buttons @endif
                   data-columns="{{ json_encode(collect($columns)->map(fn ($column) => Arr::except($column, ['label']))->values()->all(), JSON_THROW_ON_ERROR) }}"
                   data-order="{{ json_encode($order, JSON_THROW_ON_ERROR) }}"
                   @if ($scrollHeight) data-scroll-height="{{ $scrollHeight }}" @endif>
                <caption class="sr-only">{{ $title }}</caption>
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" @class([$column['className'] ?? ''])>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</section>
