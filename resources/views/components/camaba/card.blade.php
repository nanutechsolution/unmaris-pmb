@props([
    'as' => 'div',
    'padding' => 'p-5 md:p-6',
])

<{{ $as }} {{ $attributes->merge(['class' => "rounded-2xl border border-slate-200 bg-white {$padding}"]) }}>
    {{ $slot }}
</{{ $as }}>
