@props([
    'eyebrow' => 'PMB UNMARIS',
    'title',
    'description' => null,
])

<section class="relative overflow-hidden border-b border-blue-900/20 bg-gradient-to-br from-unmaris-blue via-royal-800 to-unmaris-blue text-white">
    <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-unmaris-yellow/15 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 left-1/3 h-64 w-64 rounded-full bg-royal-400/20 blur-3xl" aria-hidden="true"></div>

    <div class="public-container relative py-12 sm:py-16">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-yellow">{{ $eyebrow }}</p>
        <h1 class="mt-2 max-w-3xl text-3xl font-black leading-tight tracking-tight sm:text-4xl lg:text-[2.6rem]">{{ $title }}</h1>

        @if ($description)
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-blue-100 sm:text-base">{{ $description }}</p>
        @endif

        @isset($actions)
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                {{ $actions }}
            </div>
        @endisset
    </div>
</section>
