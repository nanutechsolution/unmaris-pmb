@props([
    'steps' => [],
    'current' => 1,
])

@php
    $current = (int) $current;
@endphp

<ol {{ $attributes->merge(['class' => 'flex items-start gap-1.5 sm:gap-3']) }}>
    @foreach ($steps as $number => $label)
        @php
            $isDone = $number < $current;
            $isCurrent = $number === $current;
        @endphp
        <li class="flex min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <span @class([
                'flex h-9 w-9 shrink-0 items-center justify-center rounded-full border text-sm font-semibold',
                'border-brand-600 bg-brand-600 text-white' => $isDone,
                'border-brand-600 bg-white text-brand-700' => $isCurrent,
                'border-slate-300 bg-white text-slate-500' => ! $isDone && ! $isCurrent,
            ]) aria-hidden="true">{{ $number }}</span>

            <span @class([
                'hidden truncate text-xs font-medium sm:block',
                'text-brand-700' => $isCurrent || $isDone,
                'text-slate-500' => ! $isDone && ! $isCurrent,
            ])>{{ $label }}</span>

            @unless ($loop->last)
                <span class="h-px flex-1 bg-slate-200" aria-hidden="true"></span>
            @endunless
        </li>
    @endforeach
</ol>
