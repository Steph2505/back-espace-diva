@props(['type' => 'info'])

@php
$icons = ['success' => 'check-circle', 'danger' => 'exclamation-circle', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'];
$icon  = $icons[$type] ?? 'info-circle';
@endphp

<div class="alert alert--{{ $type }}">
    <i class="fas fa-{{ $icon }}"></i>
    <div>{{ $slot }}</div>
</div>
