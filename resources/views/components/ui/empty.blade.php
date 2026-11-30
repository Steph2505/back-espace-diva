{{-- <x-ui.empty icon="fas fa-box-open" title="Aucun article" text="Créez votre premier article."> <x-ui.button …/> </x-ui.empty> --}}
@props(['icon' => 'fas fa-inbox', 'title' => 'Aucun résultat', 'text' => null])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <i class="{{ $icon }}"></i>
    <h4>{{ $title }}</h4>
    @if($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
</div>
