@props([
    'tone' => 'neutral',
])

@php
    $tones = [
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'info' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'valid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'rejected' => 'bg-red-50 text-red-700 ring-red-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ' . ($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
