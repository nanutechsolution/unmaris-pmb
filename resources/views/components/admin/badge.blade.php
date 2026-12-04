@props(['tone' => 'slate', 'dot' => false])

@php
    $tones = [
        'blue' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/10',
        'green' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        'yellow' => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
        'red' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/10',
        'slate' => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        'violet' => 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/10',
        'orange' => 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-600/10',
        'teal' => 'bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/10',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'adm-badge ' . ($tones[$tone] ?? $tones['slate'])]) }}>
    @if ($dot)
        <span class="adm-badge-dot"></span>
    @endif
    {{ $slot }}
</span>
