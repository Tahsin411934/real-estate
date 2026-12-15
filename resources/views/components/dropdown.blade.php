@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-white'])

@php
    $alignmentClasses = match ($align) {
        'left' => 'start-0',
        'top' => 'origin-top',
        default => 'end-0',
    };
    $width = $width === '48' ? 'w-48' : $width;
@endphp

<div class="relative" data-dropdown>
    <div data-dropdown-trigger>{{ $trigger }}</div>
    <div hidden data-dropdown-panel class="absolute z-50 mt-2 rounded-md shadow-lg {{ $width }} {{ $alignmentClasses }}">
        <div class="rounded-md ring-1 ring-black/5 {{ $contentClasses }}">{{ $content }}</div>
    </div>
</div>
