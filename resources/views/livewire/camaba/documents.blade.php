<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application)
        <x-camaba.card class="text-center">
            <h1 class="text-lg font-bold text-slate-900">Dokumen belum tersedia</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $setupError ?? 'Belum ada pendaftaran aktif.' }}</p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        @php
            $isDraftStage = $application->status === \App\Enums\ApplicationStatus::Draft;
            $isRevision = $application->status === \App\Enums\ApplicationStatus::NeedsRevision;
            $isEditable = $application->isEditable();
            $rejectedRequiredDocs = $isRevision
                ? $application->documents()
                    ->whereIn('document_requirement_id', $application->requiredDocumentRequirements()->pluck('id'))
                    ->where('status', \App\Enums\DocumentStatus::Rejected->value)
                    ->with('requirement')
                    ->get()
                    ->pluck('requirement.name')
                    ->filter()
                : collect();
            $paymentRejected = $isRevision && $application->payment?->status === \App\Enums\PaymentStatus::Rejected;
            $formIncomplete = $isRevision && (! $application->profileComplete() || ! $application->educationComplete() || ! $application->familyComplete());
        @endphp

        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Unggah Berkas</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Dokumen Pendaftaran</h1>
                <p class="mt-1 text-sm text-slate-600">Berkas disimpan privat dan hanya dapat diakses oleh Anda serta panitia berwenang.</p>
            </div>
            <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600">{{ $application->uploadedRequiredDocumentsCount() }}/{{ $application->requiredDocumentRequirements()->count() }} wajib</span>
        </div>

        @if ($statusMessage)
            <x-camaba.alert tone="success">{{ $statusMessage }}</x-camaba.alert>
        @endif

        @if ($isDraftStage)
            <x-camaba.alert tone="info" title="Dokumen masih draft">
                Unggah dan ganti berkas sebanyak yang diperlukan. Berkas baru dikirim ke panitia setelah Anda mengajukan pendaftaran.
            </x-camaba.alert>
        @elseif ($isRevision)
            @if ($rejectedRequiredDocs->isNotEmpty())
                <x-camaba.alert tone="warning" title="Perbaiki dokumen yang ditolak">
                    Dokumen berikut perlu diganti: {{ $rejectedRequiredDocs->implode(', ') }}. Unggah berkas pengganti di bawah ini, lalu kirim ulang pendaftaran. Panitia hanya akan memeriksa berkas setelah Anda mengirim ulang.
                </x-camaba.alert>
            @endif
            @if ($paymentRejected)
                <x-camaba.alert tone="warning" title="Perbaiki pembayaran">
                    Bukti pembayaran Anda ditolak{{ $application->payment->rejection_reason ? ': '.$application->payment->rejection_reason : '' }}. Unggah bukti baru di halaman Pembayaran, lalu kirim ulang pendaftaran. <a href="{{ route('camaba.pembayaran') }}" class="font-bold underline">Buka Pembayaran</a>
                </x-camaba.alert>
            @endif
            @if ($formIncomplete)
                <x-camaba.alert tone="warning" title="Perbaiki data formulir">
                    Sebagian data formulir Anda belum lengkap atau perlu diperbaiki. <a href="{{ route('camaba.formulir') }}" class="font-bold underline">Buka Formulir</a>
                </x-camaba.alert>
            @endif
            @if ($rejectedRequiredDocs->isEmpty() && ! $paymentRejected && ! $formIncomplete)
                <x-camaba.alert tone="warning" title="Perbaiki pendaftaran Anda">
                    Pendaftaran Anda dikembalikan untuk diperbaiki. Periksa kembali pembayaran, formulir, dan dokumen Anda, lakukan perbaikan yang diminta, lalu kirim ulang pendaftaran.
                </x-camaba.alert>
            @endif
        @elseif (! $isEditable)
            <x-camaba.alert tone="info" title="Dokumen terkunci">Pendaftaran sudah diajukan. Dokumen hanya dapat diunggah ulang jika panitia meminta perbaikan.</x-camaba.alert>
        @endif

        @error('uploads') <x-camaba.alert tone="danger">{{ $message }}</x-camaba.alert> @enderror
        @error('submit') <x-camaba.alert tone="danger">{{ $message }}</x-camaba.alert> @enderror

        <div class="space-y-3">
            @forelse ($requirements as $requirement)
                @php
                    $document = $application->documents->firstWhere('document_requirement_id', $requirement->id);
                    $versions = $application->documentVersions
                        ->where('document_requirement_id', $requirement->id)
                        ->sortByDesc('version_number');
                    $showVersions = ! $isDraftStage && $versions->isNotEmpty();
                    $lastRejected = $versions->firstWhere('status', \App\Enums\DocumentStatus::Rejected);
                    $rejectionNote = $document?->notes ?: $lastRejected?->rejection_reason;
                @endphp
                <x-camaba.card wire:key="document-requirement-{{ $requirement->id }}">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-900">{{ $requirement->name }}</h2>
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                    'bg-red-50 text-red-700' => $requirement->is_required,
                                    'bg-slate-100 text-slate-600' => ! $requirement->is_required,
                                ])>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</span>
                                @if ($document)
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-slate-100 text-slate-600' => $document->status->value === 'draft',
                                        'bg-emerald-50 text-emerald-700' => $document->status->value === 'approved',
                                        'bg-amber-50 text-amber-700' => $document->status->value === 'pending',
                                        'bg-red-50 text-red-700' => $document->status->value === 'rejected',
                                    ])>{{ $document->status->label() }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $requirement->description }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">{{ strtoupper(str_replace(',', ', ', $requirement->allowed_extensions)) }} &middot; maks. {{ ($mb = $requirement->max_size_kb / 1024) < 1 ? $requirement->max_size_kb.' KB' : rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.').' MB' }}</p>

                            @if ($rejectionNote && ! $isDraftStage)
                                <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">Catatan panitia: {{ $rejectionNote }}</p>
                            @endif

                            @if ($showVersions)
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-[11px] font-semibold text-unmaris-blue">Riwayat versi ({{ $versions->count() }})</summary>
                                    <ul class="mt-1 space-y-0.5">
                                        @foreach ($versions as $version)
                                            <li class="text-[11px] text-slate-500">
                                                v{{ $version->version_number }} · {{ $version->status->label() }}
                                                @if ($version->submitted_at)
                                                    · dikirim {{ $version->submitted_at->translatedFormat('d M Y H:i') }}
                                                @endif
                                                @if ($version->hasFile())
                                                    · <a href="{{ route('files.document.version', $version) }}" target="_blank" rel="noopener" class="font-semibold text-unmaris-blue hover:underline">lihat</a>
                                                @endif
                                                @if ($version->rejection_reason)
                                                    <span class="block text-red-600">Catatan: {{ $version->rejection_reason }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </div>

                        @if ($document?->hasFile())
                            <a href="{{ route('files.document', $document) }}" target="_blank" rel="noopener"
                               class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Lihat Berkas
                            </a>
                        @endif
                    </div>

                    @if ($isEditable)
                        <div class="mt-4 border-t border-slate-100 pt-4"
                             x-data="{ uploading: false, progress: 0 }"
                             x-on:livewire-upload-start="uploading = true; progress = 0"
                             x-on:livewire-upload-progress="progress = $event.detail.progress"
                             x-on:livewire-upload-finish="uploading = false"
                             x-on:livewire-upload-error="uploading = false">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    @if ($document?->hasFile())
                                        <p class="truncate text-xs font-semibold text-slate-700">{{ $document->original_name }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            {{ number_format($document->size_kb / 1024, 1) }} MB
                                            @if ($document->uploaded_at)
                                                &middot; diunggah {{ $document->uploaded_at->translatedFormat('d M Y H:i') }}
                                            @endif
                                        </p>
                                    @else
                                        <p class="text-xs text-slate-500">Belum ada berkas. Pilih file untuk mulai mengunggah.</p>
                                    @endif
                                </div>

                                <label for="document-input-{{ $requirement->id }}"
                                       class="inline-flex min-h-[42px] shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50 focus-within:ring-2 focus-within:ring-unmaris-blue">
                                    <x-camaba.icon name="upload" size="sm" />
                                    <span>{{ $document?->hasFile() ? 'Ganti Berkas' : 'Pilih Berkas' }}</span>
                                    <input id="document-input-{{ $requirement->id }}" type="file"
                                           wire:model="uploads.{{ $requirement->id }}"
                                           accept=".{{ implode(',.', $requirement->extensions()) }}"
                                           class="sr-only">
                                </label>
                            </div>

                            <div x-show="uploading" x-cloak class="mt-3">
                                <div class="flex items-center justify-between text-[11px] font-semibold text-unmaris-blue">
                                    <span>Mengunggah berkas...</span>
                                    <span x-text="progress + '%'"></span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-unmaris-blue transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                                </div>
                            </div>

                            <p x-show="! uploading" x-cloak class="mt-2 text-[11px] text-slate-400">
                                @if ($isDraftStage)
                                    Berkas disimpan sebagai draft dan belum dikirim ke panitia.
                                @else
                                    Berkas pengganti akan dikirim setelah pendaftaran dikirim ulang.
                                @endif
                            </p>

                            @error('uploads.'.$requirement->id) <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </x-camaba.card>
            @empty
                <x-camaba.card class="text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada persyaratan dokumen.</p>
                    <p class="mt-1 text-xs text-slate-500">Hubungi panitia PMB untuk informasi lebih lanjut.</p>
                </x-camaba.card>
            @endforelse
        </div>

        @if ($isEditable)
            <x-camaba.card>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $isRevision ? 'Kirim Ulang Pendaftaran' : 'Ajukan Pendaftaran' }}</h2>
                        @if ($submissionBlockers)
                            <p class="mt-1 text-xs font-semibold text-slate-700">Yang masih perlu dilengkapi:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs leading-relaxed text-slate-600">
                                @foreach ($submissionBlockers as $blocker)
                                    <li>{{ $blocker }}</li>
                                @endforeach
                            </ul>
                        @elseif ($isRevision)
                            <p class="mt-1 text-xs text-slate-600">Setelah dikirim ulang, data dan seluruh dokumen akan diperiksa kembali oleh panitia.</p>
                        @else
                            <p class="mt-1 text-xs text-slate-600">Semua persyaratan sudah lengkap, termasuk dokumen wajib yang tersimpan sebagai draft. Dokumen akan dikirim ke panitia setelah Anda mengajukan pendaftaran — tidak perlu mengunggah ulang.</p>
                        @endif
                    </div>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled" @disabled($submissionBlockers !== [])
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50">
                        {{ $isRevision ? 'Kirim Ulang Pendaftaran' : 'Ajukan Pendaftaran' }}
                    </button>
                </div>
            </x-camaba.card>
        @else
            <div class="flex flex-col gap-2 sm:flex-row">
                <x-camaba.button href="{{ route('camaba.pembayaran') }}" variant="primary">Buka Pembayaran</x-camaba.button>
                <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary">Kembali ke Beranda</x-camaba.button>
            </div>
        @endif
    @endif
</div>
