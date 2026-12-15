@props(['href' => null])

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class('btn-primary') }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class('btn-primary')->merge(['type' => 'submit']) }}>{{ $slot }}</button>
@endif
