@php
    $styles = [
        'success' => 'bg-emerald-50 border-emerald-300 text-emerald-950',
        'error' => 'bg-rose-50 border-rose-300 text-rose-950',
        'warning' => 'bg-amber-50 border-amber-300 text-amber-950',
        'info' => 'bg-sky-50 border-sky-300 text-sky-950',
    ];
    $colors = [
        'success' => '#064e3b',
        'error' => '#4c0519',
        'warning' => '#451a03',
        'info' => '#082f49',
    ];
    $icons = [
        'success' => 'fa-solid fa-circle-check',
        'error' => 'fa-solid fa-circle-exclamation',
        'warning' => 'fa-solid fa-triangle-exclamation',
        'info' => 'fa-solid fa-circle-info',
    ];
    $type = $type ?? 'info';
    $style = $styles[$type] ?? $styles['info'];
    $color = $colors[$type] ?? $colors['info'];
    $icon = $icons[$type] ?? $icons['info'];
@endphp

<div {{ $attributes->merge(['class' => "border-l-4 rounded-r-xl p-4 shadow-sm flex items-start gap-3 $style"]) }} role="alert" style="color: {{ $color }} !important;">
    <i class="{{ $icon }} text-lg mt-0.5 shrink-0" style="color: {{ $color }} !important;"></i>
    <div class="text-sm font-medium leading-relaxed" style="color: {{ $color }} !important;">{{ $slot }}</div>
</div>
