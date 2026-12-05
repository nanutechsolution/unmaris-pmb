<div class="adm-page">
    <x-admin.page-header title="Pemetaan Referer Lama" eyebrow="Referensi & Komisi" subtitle="Tautkan snapshot referer lama ke master referer secara manual. Snapshot historis tidak pernah diubah oleh halaman ini.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.index') }}" class="adm-btn-secondary">Kembali ke Referensi & Komisi</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('linkReferrerId') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('newName') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('skipNote') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Belum Terpetakan</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $counts['unmapped'] }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Menunggu penautan manual petugas</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sudah Tertaut</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $counts['mapped'] }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Terhubung ke master referer</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ditinjau Tanpa Master</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $counts['skipped'] }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Sudah diperiksa petugas</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Snapshot Referer</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $counts['all'] }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Data lama yang terbaca sistem</p>
        </x-admin.card>
    </div>

    <x-admin.card>
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap gap-2">
                @foreach (['unmapped' => 'Belum terpetakan', 'mapped' => 'Sudah tertaut', 'skipped' => 'Ditinjau tanpa master', 'all' => 'Semua'] as $value => $label)
                    <button type="button" wire:click="setQueue('{{ $value }}')"
                        class="{{ $queue === $value ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="w-full lg:w-80">
                <label class="adm-label" for="mapping-search">Cari nama referer, nomor pendaftaran, atau NIM/NIP</label>
                <input id="mapping-search" type="text" wire:model.live.debounce.400ms="search" class="adm-input" placeholder="Ketik kata kunci...">
            </div>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Pendaftar</th>
                        <th class="px-3 py-2">Snapshot Referer</th>
                        <th class="px-3 py-2">NIM/NIP</th>
                        <th class="px-3 py-2">Komisi</th>
                        <th class="px-3 py-2">Status Tautan</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr wire:key="mapping-app-{{ $application->id }}" class="border-b border-slate-100 align-top">
                            <td class="px-3 py-3">
                                <p class="font-semibold text-slate-900">{{ $application->user?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $application->registration_number }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-semibold text-slate-900">{{ $application->referrer_name }}</p>
                                <p class="text-xs text-slate-500">{{ $application->referralCategory?->name ?? $application->referral_category_name ?? '-' }}</p>
                                @if ($application->referrer_identity)
                                    <p class="text-xs text-slate-500">Kontak lama: {{ $application->referrer_identity }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-700">{{ $application->referrer_internal_id ?: '-' }}</td>
                            <td class="px-3 py-3">
                                @if ($application->referralCommission)
                                    <x-admin.badge :tone="$application->referralCommission->status->tone()">{{ $application->referralCommission->status->label() }}</x-admin.badge>
                                @else
                                    <span class="text-xs text-slate-400">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($application->referrer)
                                    <x-admin.badge tone="green">Master: {{ $application->referrer->name }}</x-admin.badge>
                                @elseif ($application->latest_review_action === 'skipped_unlinked')
                                    <x-admin.badge tone="slate">Ditinjau tanpa master</x-admin.badge>
                                @else
                                    <x-admin.badge tone="amber">Belum tertaut</x-admin.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right">
                                <button type="button" wire:click="selectApplication({{ $application->id }})" class="adm-btn-ghost adm-btn-sm">Pilih</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-sm text-slate-500">Tidak ada data pada antrean ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $applications->links() }}
        </div>
    </x-admin.card>

    @if ($selected)
        <x-admin.card title="Penautan: {{ $selected->registration_number }}" subtitle="Penautan hanya mengisi referer_id. Seluruh field snapshot di bawah tetap persis seperti tersimpan.">
            <div class="flex items-start justify-between gap-3">
                <dl class="grid gap-2 text-sm sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama snapshot</dt>
                        <dd class="font-semibold text-slate-900">{{ $selected->referrer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori snapshot</dt>
                        <dd class="text-slate-700">{{ $selected->referralCategory?->name ?? $selected->referral_category_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">NIM/NIP snapshot</dt>
                        <dd class="text-slate-700">{{ $selected->referrer_internal_id ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kontak lama</dt>
                        <dd class="text-slate-700">{{ $selected->referrer_identity ?: '-' }}</dd>
                    </div>
                </dl>
                <button type="button" wire:click="closeSelection" class="adm-btn-ghost adm-btn-sm shrink-0">Tutup</button>
            </div>

            @if ($strongCandidates->isNotEmpty())
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-sm font-bold text-emerald-900">Kandidat kuat — NIM/NIP dan kategori sama</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($strongCandidates as $candidate)
                            <button type="button" wire:click="$set('linkReferrerId', {{ $candidate->id }})" class="adm-btn-secondary adm-btn-sm">
                                {{ $candidate->name }} ({{ $candidate->referralCategory?->name }}){{ $candidate->internal_id ? ' — '.$candidate->internal_id : '' }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($hintCandidates->isNotEmpty())
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-bold text-amber-900">Petunjuk saja — bukan bukti orang yang sama</p>
                    <p class="mt-1 text-xs text-amber-800">Kemiripan nama, telepon, atau email tidak menggabungkan data otomatis. Periksa identitas orangnya sebelum memilih.</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($hintCandidates as $candidate)
                            <button type="button" wire:click="$set('linkReferrerId', {{ $candidate->id }})" class="adm-btn-secondary adm-btn-sm">
                                {{ $candidate->name }} ({{ $candidate->referralCategory?->name }}){{ $candidate->phone ? ' — '.$candidate->phone : '' }}{{ $candidate->email ? ' — '.$candidate->email : '' }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-6 grid gap-6 xl:grid-cols-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tautkan ke master yang sudah ada</h3>
                    <label class="adm-label mt-3" for="master-search">Cari master referer</label>
                    <input id="master-search" type="text" wire:model.live.debounce.300ms="masterSearch" class="adm-input" placeholder="Nama, NIM/NIP, telepon, atau email...">
                    <label class="adm-label mt-3" for="link-referrer">Master referer</label>
                    <select id="link-referrer" wire:model="linkReferrerId" class="adm-input">
                        <option value="">— Pilih master referer —</option>
                        @foreach ($masterOptions as $option)
                            <option value="{{ $option->id }}">
                                {{ $option->name }} — {{ $option->referralCategory?->name }}{{ $option->internal_id ? ' — '.$option->internal_id : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('linkReferrerId') <span class="adm-error">{{ $message }}</span> @enderror
                    <label class="adm-label mt-3" for="link-note">Catatan penautan (opsional)</label>
                    <textarea id="link-note" wire:model="linkNote" rows="2" class="adm-input" placeholder="Dasar penautan oleh petugas"></textarea>
                    <button type="button" wire:click="linkSelected" wire:loading.attr="disabled" class="adm-btn-primary mt-3">Tautkan ke Master Terpilih</button>

                    <div class="mt-8 border-t border-slate-200 pt-5">
                        <h3 class="text-sm font-bold text-slate-900">Sudah ditinjau, tetap tanpa master</h3>
                        <p class="mt-1 text-xs text-slate-500">Data tidak diubah; keputusan dicatat dan pendaftaran keluar dari antrean belum terpetakan.</p>
                        <label class="adm-label mt-3" for="skip-note">Alasan / catatan peninjauan</label>
                        <textarea id="skip-note" wire:model="skipNote" rows="2" class="adm-input" placeholder="Contoh: data tidak dapat dipastikan orangnya"></textarea>
                        @error('skipNote') <span class="adm-error">{{ $message }}</span> @enderror
                        <button type="button" wire:click="skipSelected" wire:loading.attr="disabled" class="adm-btn-secondary mt-3">Tandai Sudah Ditinjau</button>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-900">Buat master referer baru</h3>
                    <p class="mt-1 text-xs text-slate-500">Formulir terisi dari snapshot. Periksa dan ubah seperlunya sebelum membuat master.</p>
                    <label class="adm-label mt-3" for="new-category">Kategori</label>
                    <select id="new-category" wire:model="newCategoryId" class="adm-input">
                        <option value="">— Pilih kategori —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('newCategoryId') <span class="adm-error">{{ $message }}</span> @enderror

                    <label class="adm-label mt-3" for="new-name">Nama referer</label>
                    <input id="new-name" type="text" wire:model="newName" class="adm-input">
                    @error('newName') <span class="adm-error">{{ $message }}</span> @enderror

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="adm-label mt-3" for="new-internal">NIM/NIP (bila ada)</label>
                            <input id="new-internal" type="text" wire:model="newInternalId" class="adm-input">
                            @error('newInternalId') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label mt-3" for="new-phone">Telepon (bila ada)</label>
                            <input id="new-phone" type="text" wire:model="newPhone" class="adm-input">
                            @error('newPhone') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <label class="adm-label mt-3" for="new-email">Email (bila ada)</label>
                    <input id="new-email" type="email" wire:model="newEmail" class="adm-input">
                    @error('newEmail') <span class="adm-error">{{ $message }}</span> @enderror

                    <button type="button" wire:click="createAndLinkSelected" wire:loading.attr="disabled" class="adm-btn-primary mt-4">Buat Master & Tautkan</button>
                </div>
            </div>
        </x-admin.card>
    @endif

    <x-admin.card title="Riwayat Pemetaan Terakhir" subtitle="Keputusan petugas yang tercatat pada audit penautan.">
        <div class="divide-y divide-slate-100">
            @forelse ($recentReviews as $review)
                <div wire:key="review-{{ $review->id }}" class="flex flex-col gap-1 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-semibold text-slate-900">
                            {{ $review->application?->registration_number ?? '-' }}
                            <span class="font-normal text-slate-500">— {{ $review->application?->referrer_name }}</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            @switch($review->action)
                                @case('linked') Ditautkan ke master @break
                                @case('created_and_linked') Master baru dibuat dan ditautkan @break
                                @case('skipped_unlinked') Ditinjau, tetap tanpa master @break
                                @case('corrected') Referer dikoreksi @break
                                @default {{ $review->action }}
                            @endswitch
                            @if ($review->referrer) — {{ $review->referrer->name }} @endif
                            &middot; oleh {{ $review->actor_name ?? $review->actor?->name ?? 'Sistem' }}
                            &middot; {{ $review->created_at?->format('d M Y H:i') }}
                        </p>
                        @if ($review->note)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $review->note }}</p>
                        @endif
                    </div>
                    <x-admin.badge :tone="$review->action === 'skipped_unlinked' ? 'slate' : 'green'">{{ $review->action }}</x-admin.badge>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">Belum ada keputusan pemetaan yang tercatat.</p>
            @endforelse
        </div>
    </x-admin.card>
</div>
