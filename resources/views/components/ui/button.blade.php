{{--
    <x-ui.button>Enregistrer</x-ui.button>
    <x-ui.button color="danger" variant="outline" size="sm" icon="fas fa-trash">Supprimer</x-ui.button>
    <x-ui.button href="/ventes" color="primary" variant="soft">Voir</x-ui.button>
    variant : solid (défaut) | outline | soft | ghost | link   —   :loading="true" affiche le spinner
--}}
@props(['color' => 'primary', 'variant' => 'solid', 'size' => '', 'href' => null, 'type' => 'button', 'icon' => null, 'loading' => false, 'block' => false])

@php
    $classes = 'btn ' . match ($variant) {
        'outline' => "btn--outline-{$color}",
        'soft'    => "btn--soft-{$color}",
        'ghost'   => 'btn--ghost',
        'link'    => 'btn--link',
        default   => "btn--{$color}",
    };
    if ($size)    $classes .= " btn--{$size}";
    if ($block)   $classes .= ' btn--block';
    if ($loading) $classes .= ' is-loading';
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if($icon)<i class="{{ $icon }}"></i>@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if($icon)<i class="{{ $icon }}"></i>@endif{{ $slot }}</button>
@endif
