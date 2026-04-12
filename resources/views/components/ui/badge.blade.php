@props(['type' => 'primary'])

@php
$class = match($type) {
    'success'       => 'badge--success',
    'danger'        => 'badge--danger',
    'warning'       => 'badge--warning',
    'info'          => 'badge--info',
    'stock-ok'      => 'badge--stock-ok',
    'stock-alerte'  => 'badge--stock-alerte',
    'stock-rupture' => 'badge--stock-rupture',
    default         => 'badge--primary',
};
@endphp

<span class="badge {{ $class }}">{{ $slot }}</span>
