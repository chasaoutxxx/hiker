@php
    $variantClass = match($variant ?? null) {
        'success' => 'card-success',
        'warning' => 'card-warning',
        'danger' => 'card-danger',
        'info' => 'card-info',
        default => '',
    };
    $hoverClass = ($hoverable ?? false) ? 'card-hoverable' : '';
    $accentClass = ($accent ?? false) ? 'card-header-accent' : 'card-header';
@endphp

<div {{ $attributes->merge(['class' => trim("card $variantClass $hoverClass")]) }}>
    @if(isset($title) || $slotWithHeader ?? false)
        <div class="{{ $accentClass }}">
            @if(isset($title))
                <h3 class="card-title">{{ $title }}</h3>
            @endif
            {{ $header ?? '' }}
        </div>
    @endif
    {{ $slot }}
    @if(isset($footer))
        <div class="card-footer">
            {{ $footer }}
        </div>
    @endif
</div>