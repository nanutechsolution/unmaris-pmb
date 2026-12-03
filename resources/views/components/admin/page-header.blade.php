@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'back' => null,
])

<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}"
                class="mb-2 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition hover:text-unmaris-blue">
                <x-admin.icon name="arrow-left" class="h-3.5 w-3.5" />
                Kembali
            </a>
        @endif
        @if ($eyebrow)
            <p class="adm-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 max-w-3xl text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
