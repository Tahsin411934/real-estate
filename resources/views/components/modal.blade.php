@props(['name', 'show' => false, 'maxWidth' => '2xl'])

@php
    $width = [
        'sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl',
    ][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

<dialog id="{{ $name }}" data-dialog @if ($show) data-dialog-show @endif
        aria-labelledby="{{ $name }}-title"
        class="admin-modal m-auto max-h-[90dvh] w-[calc(100%-2rem)] overflow-auto rounded-lg bg-white p-0 shadow-xl {{ $width }}">
    <div>{{ $slot }}</div>
</dialog>
