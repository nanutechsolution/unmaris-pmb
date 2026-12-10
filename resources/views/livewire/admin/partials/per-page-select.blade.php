<div class="flex items-center gap-2">
    <label for="per-page-select-{{ $this->getId() }}" class="text-xs font-medium text-slate-500">Tampilkan</label>
    <select id="per-page-select-{{ $this->getId() }}" wire:model.live="perPage" class="adm-select" style="width: auto;">
        @foreach ([10, 15, 20, 30, 50, 100] as $size)
            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
        @endforeach
    </select>
    <span class="text-xs text-slate-500">per halaman</span>
</div>
