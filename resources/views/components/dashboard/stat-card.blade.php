@props(['label', 'value', 'icon', 'color' => 'primary', 'trend' => null])

<div class="stat-card stat-card--{{ $color }}">
    <div class="stat-card__icon">
        <i class="{{ $icon }}"></i>
    </div>
    <div class="stat-card__body">
        <p class="stat-card__label">{{ $label }}</p>
        <h3 class="stat-card__value">{{ $value }}</h3>
        @if($trend)
            <span class="stat-card__trend">{{ $trend }}</span>
        @endif
    </div>
</div>
