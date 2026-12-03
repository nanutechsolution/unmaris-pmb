@props(['type' => 'info', 'title' => null])

@php
    $styles = [
        'success' => ['wrap' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'icon' => 'check-circle', 'iconColor' => 'text-emerald-600'],
        'error' => ['wrap' => 'border-red-200 bg-red-50 text-red-800', 'icon' => 'x-circle', 'iconColor' => 'text-red-600'],
        'warning' => ['wrap' => 'border-amber-200 bg-amber-50 text-amber-900', 'icon' => 'alert', 'iconColor' => 'text-amber-600'],
        'info' => ['wrap' => 'border-blue-200 bg-blue-50 text-blue-900', 'icon' => 'info', 'iconColor' => 'text-blue-600'],
    ];
    $s = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm ' . $s['wrap']]) }}>
    <x-admin.icon :name="$s['icon']" class="mt-0.5 h-4 w-4 shrink-0 {{ $s['iconColor'] }}" />
    <div class="min-w-0 leading-relaxed">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
</div>
