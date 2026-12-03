@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<section {{ $attributes->merge(['class' => 'adm-card']) }}>
    @if ($title || isset($actions))
        <header class="adm-card-header">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="adm-section-title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="adm-section-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding ? 'adm-card-body' : '' }}">
        {{ $slot }}
    </div>
</section>
