@props([
    'href',
    'icon' => 'chevron-right',
    'active' => false,
])

<a href="{{ $href }}" @class(['adm-nav-item', 'group', 'adm-nav-item-active' => $active])
    @if ($active) aria-current="page" @endif>
    <x-admin.icon :name="$icon" class="adm-nav-item-icon" />
    <span class="flex-1 truncate">{{ $slot }}</span>
</a>
