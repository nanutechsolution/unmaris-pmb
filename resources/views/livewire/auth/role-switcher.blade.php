<div>
    @if ($roles->count() > 1)
        <div class="hidden items-center gap-2 sm:flex">
            <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Role aktif</span>
            <select wire:change="switchTo($event.target.value)" class="adm-select adm-select-sm w-44 text-xs">
                <option value="">Gabungan semua role</option>
                @foreach ($roles as $roleModel)
                    <option value="{{ $roleModel->name }}" @selected($activeRole?->name === $roleModel->name)>{{ $roleModel->displayName() }}</option>
                @endforeach
            </select>
            @error('role') <span class="text-[11px] text-red-600">{{ $message }}</span> @enderror
        </div>
    @elseif ($activeRole || $legacyRole)
        <span class="hidden items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-slate-500 sm:inline-flex">
            {{ $activeRole?->displayName() ?? $legacyRole?->label() }}
        </span>
    @endif
</div>
