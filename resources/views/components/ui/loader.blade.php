@props(['size' => 'md', 'text' => 'Chargement...', 'inline' => false])

@php
    $sizes = ['sm' => '1rem', 'md' => '1.5rem', 'lg' => '2.5rem'];
    $fontSize = $sizes[$size] ?? '1.5rem';
    $style = $inline
        ? 'display:inline-flex;align-items:center;gap:.5rem'
        : 'display:flex;flex-direction:column;align-items:center;justify-content:center;padding:2rem;gap:.75rem';
@endphp

<div {{ $attributes->merge(['style' => $style]) }}>
    <i class="fas fa-spinner fa-spin" style="font-size:{{ $fontSize }};color:#7B3FA0"></i>
    @if($text)
    <span style="color:#888;font-size:.85rem">{{ $text }}</span>
    @endif
</div>
