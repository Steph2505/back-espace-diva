{{--
    <x-ui.card title="Dernières ventes" icon="fas fa-receipt">
        <x-slot:actions><x-ui.button size="sm" href="…">Voir tout</x-ui.button></x-slot:actions>
        …contenu…
        <x-slot:footer>…</x-slot:footer>
    </x-ui.card>
    Modificateurs : accent, flat, flush, compact
--}}
@props(['title' => null, 'icon' => null, 'accent' => false, 'flat' => false, 'flush' => false, 'compact' => false])

<div {{ $attributes->merge(['class' => 'card'
    . ($accent ? ' card--accent' : '') . ($flat ? ' card--flat' : '')
    . ($flush ? ' card--flush' : '') . ($compact ? ' card--compact' : '')]) }}>
    @if($title || isset($actions))
        <div class="card__header">
            <h3 class="card__title">@if($icon)<i class="{{ $icon }} text-primary"></i> @endif{{ $title }}</h3>
            @isset($actions)<div class="btn-bar">{{ $actions }}</div>@endisset
        </div>
    @endif

    {{ $slot }}

    @isset($footer)<div class="card__footer">{{ $footer }}</div>@endisset
</div>
