@props(['name' => 'menu'])

<svg {{ $attributes->class('size-5') }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @if (in_array($name, ['collapse', 'expand'], true))
        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
        <path d="M9 3v18"></path>
        <path d="{{ $name === 'collapse' ? 'm16 9-3 3 3 3' : 'm13 9 3 3-3 3' }}"></path>
    @elseif ($name === 'close')
        <path d="m6 6 12 12M6 18 18 6"></path>
    @else
        <path d="M4 6h16M4 12h16M4 18h16"></path>
    @endif
</svg>
