@props(['icon' => 'document', 'title' => 'Belum ada data', 'description' => null])

<div class="flex flex-col items-center justify-center px-6 py-12 text-center">
    <span class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-admin.icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
