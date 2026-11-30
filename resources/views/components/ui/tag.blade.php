{{--
    <x-ui.tag color="primary">Boissons</x-ui.tag>
    <x-ui.tag color="info" removable @click-remove="…">Filtre</x-ui.tag>   (le bouton × émet l'attribut x-on:remove)
--}}
@props(['color' => null, 'size' => null, 'outline' => false, 'removable' => false])

@php
    $cls = 'tag'
        . ($color ? " tag--{$color}" : '')
        . ($size ? " tag--{$size}" : '')
        . ($outline ? ' tag--outline' : '');
@endphp

<span {{ $attributes->only('class')->merge(['class' => $cls]) }}>
    {{ $slot }}
    @if($removable)
        <button type="button" class="tag__remove" aria-label="Retirer" {{ $attributes->except('class') }}>&times;</button>
    @endif
</span>
