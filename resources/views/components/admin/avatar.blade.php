@props(['name' => '?', 'path' => null, 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-10 w-10 text-sm',
        'lg' => 'h-12 w-12 text-base',
        'xl' => 'h-16 w-16 text-xl',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $initial = strtoupper(mb_substr(trim((string) $name), 0, 1));
@endphp

@if ($path)
    <img src="{{ asset('storage/' . $path) }}" alt="{{ $name }}"
        {{ $attributes->merge(['class' => "shrink-0 rounded-full object-cover ring-1 ring-slate-200 $sizeClass"]) }}>
@else
    <span
        {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full bg-unmaris-blue/10 font-bold text-unmaris-blue ring-1 ring-unmaris-blue/10 $sizeClass"]) }}>
        {{ $initial ?: '?' }}
    </span>
@endif
