@props(['size' => 'md', 'text' => 'Chargement...', 'inline' => false])

@php
    $mod = collect([
        $inline ? 'loading-block--inline' : null,
        $size === 'lg' ? 'loading-block--lg' : ($size === 'sm' ? 'loading-block--sm' : null),
    ])->filter()->implode(' ');
@endphp

<div {{ $attributes->merge(['class' => trim('loading-block ' . $mod)]) }}>
    <span class="spinner"></span>
    @if($text)<span>{{ $text }}</span>@endif
</div>
