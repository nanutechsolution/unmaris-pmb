@props([
    'eyebrow' => null,
    'title',
    'description' => null,
])

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        @if ($eyebrow)
            <p class="public-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="mt-1 public-section-title">{{ $title }}</h2>
        @if ($description)
            <p class="mt-2 max-w-2xl public-prose">{{ $description }}</p>
        @endif
    </div>

    @isset($link)
        <div class="shrink-0">{{ $link }}</div>
    @endisset
</div>
