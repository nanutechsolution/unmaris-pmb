@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'blue',
    'href' => null,
])

@php
    $tones = [
        'blue' => ['bg' => 'bg-blue-50', 'text' => 'text-unmaris-blue', 'ring' => 'ring-blue-100'],
        'green' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-100'],
        'yellow' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'ring' => 'ring-amber-100'],
        'red' => ['bg' => 'bg-red-50', 'text' => 'text-red-700', 'ring' => 'ring-red-100'],
        'slate' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'ring' => 'ring-slate-200'],
        'violet' => ['bg' => 'bg-violet-50', 'text' => 'text-violet-700', 'ring' => 'ring-violet-100'],
        'teal' => ['bg' => 'bg-teal-50', 'text' => 'text-teal-700', 'ring' => 'ring-teal-100'],
        'orange' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'ring' => 'ring-orange-100'],
    ];
    $t = $tones[$tone] ?? $tones['blue'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    class="adm-stat group block @if ($href) transition hover:-translate-y-0.5 hover:shadow-md @endif">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="adm-stat-label">{{ $label }}</p>
            <p class="adm-stat-value">{{ $value }}</p>
            @if ($hint)
                <p class="adm-stat-hint">{{ $hint }}</p>
            @endif
        </div>
        @if ($icon)
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ring-1 {{ $t['bg'] }} {{ $t['text'] }} {{ $t['ring'] }}">
                <x-admin.icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
</{{ $tag }}>
