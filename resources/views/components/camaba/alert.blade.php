@props([
    'tone' => 'info',
    'title' => null,
])

@php
    $tones = [
        'info' => 'border-brand-200 bg-brand-50 text-brand-800',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-red-200 bg-red-50 text-red-800',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border p-4 text-sm ' . ($tones[$tone] ?? $tones['info'])]) }} role="status">
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif
    <div class="{{ $title ? 'mt-1' : '' }}">{{ $slot }}</div>
</div>
