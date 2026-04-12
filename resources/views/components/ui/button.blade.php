@props(['color' => 'primary', 'size' => '', 'href' => null, 'type' => 'button'])

@php
$classes = "btn btn--{$color}";
if ($size) $classes .= " btn--{$size}";
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
