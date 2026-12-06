<div class="adm-page">
    <x-admin.page-header title="Pengaturan Komisi" eyebrow="Komisi Referral PMB" subtitle="Kelola kategori pemberi referensi dan aturan nominal komisi per jalur masuk. Perubahan di sini memengaruhi komisi yang lahir dari pembayaran pendaftaran berikutnya." />

    @include('livewire.admin.referrals.partials.subnav')

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <x-admin.card title="Kategori Pemberi Referensi" subtitle="Kategori orang yang membawa atau merekomendasikan calon mahasiswa.">
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="flex-1">
                    <label class="adm-label" for="category-name">Nama Kategori</label>
                    <input id="category-name" type="text" wire:model="categoryName" class="adm-input" placeholder="Contoh: Alumni">
                    @error('categoryName') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:w-28">
                    <label class="adm-label" for="category-sort">Urutan</label>
                    <input id="category-sort" type="number" min="0" wire:model="categorySort" class="adm-input">
                </div>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="saveCategory" wire:loading.attr="disabled" class="adm-btn-primary">{{ $editingCategoryId ? 'Simpan Perubahan' : 'Tambah Kategori' }}</button>
                    @if ($editingCategoryId)
                        <button type="button" wire:click="$set('editingCategoryId', null)" class="adm-btn-secondary">Batal</button>
                    @endif
                </div>
            </div>

            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <div class="flex items-center justify-between gap-3 py-3" wire:key="category-{{ $category->id }}">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $category->name }}</p>
                            <p class="text-xs text-slate-500">{{ $category->applications_count }} pendaftaran &middot; {{ $category->commission_rules_count }} aturan komisi</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-admin.badge :tone="$category->is_active ? 'green' : 'slate'" dot>{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            <button type="button" wire:click="editCategory({{ $category->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            <button type="button" wire:click="toggleCategory({{ $category->id }})" class="adm-btn-ghost adm-btn-sm">{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Belum ada kategori pemberi referensi.</p>
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card title="Aturan Komisi" subtitle="Nominal komisi per jalur masuk dan kategori pemberi referensi.">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="adm-label" for="rule-path">Jalur Masuk</label>
                    <select id="rule-path" wire:model="rulePathId" class="adm-select">
                        <option value="">Pilih jalur</option>
                        @foreach ($paths as $path)
                            <option value="{{ $path->id }}">{{ $path->name }}</option>
                        @endforeach
                    </select>
                    @error('rulePathId') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="adm-label" for="rule-category">Kategori Pemberi Referensi</label>
                    <select id="rule-category" wire:model="ruleCategoryId" class="adm-select">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('ruleCategoryId') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label class="adm-label" for="rule-amount">Nominal Komisi (Rp)</label>
                    <input id="rule-amount" type="number" min="0" step="1000" wire:model="ruleAmount" class="adm-input" placeholder="100000">
                    @error('ruleAmount') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="saveRule" wire:loading.attr="disabled" class="adm-btn-primary">{{ $editingRuleId ? 'Simpan Perubahan' : 'Simpan Aturan' }}</button>
                @if ($editingRuleId)
                    <button type="button" wire:click="$set('editingRuleId', null)" class="adm-btn-secondary">Batal</button>
                @endif
            </div>

            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($rules as $rule)
                    <div class="flex items-center justify-between gap-3 py-3" wire:key="rule-{{ $rule->id }}">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $rule->admissionPath?->name ?? '-' }} &middot; {{ $rule->referralCategory?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">Rp {{ number_format((float) $rule->amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-admin.badge :tone="$rule->is_active ? 'green' : 'slate'" dot>{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            <button type="button" wire:click="editRule({{ $rule->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            <button type="button" wire:click="toggleRule({{ $rule->id }})" class="adm-btn-ghost adm-btn-sm">{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Belum ada aturan komisi. Pendaftaran dengan referensi tanpa aturan tidak menghasilkan komisi.</p>
                @endforelse
            </div>
        </x-admin.card>
    </div>
</div>
