<div class="adm-page">
    <x-admin.page-header :title="$application->applicantName()" :back="route('admin.applications.index')" eyebrow="Detail Pendaftaran" :subtitle="($application->registration_number ? 'No. Pendaftaran '.$application->registration_number : 'Nomor pendaftaran belum diterbitkan').' · '.($application->admissionPeriod?->name ?? '-')">
        <x-slot:actions>
            @if ($canSelect && in_array($application->status->value, ['verified', 'accepted', 'rejected'], true))
                <a href="{{ route('admin.selection.index', ['search' => $application->registration_number]) }}" class="adm-btn-secondary">
                    <x-admin.icon name="target" class="h-4 w-4" /> Seleksi
                </a>
            @endif
            <x-admin.badge :tone="$application->status->tone()" dot>{{ $application->status->label() }}</x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('verification') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-6 xl:grid-cols-[1.5fr_0.5fr]">
        <div class="space-y-6">
            <x-admin.card title="Data Pribadi" subtitle="Data tersimpan saat pendaftaran diajukan.">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="adm-eyebrow">Nama Lengkap</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->profile?->full_name ?? $application->applicantName() }}</dd></div>
                    <div><dt class="adm-eyebrow">Email</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->profile?->email ?? $application->applicantEmail() ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">NIK</dt><dd class="mt-1 text-sm text-slate-700">@if ($canViewSensitive){{ $application->profile?->nik ?? '-' }}@else<span class="text-slate-400">Disembunyikan</span>@endif</dd></div>
                    <div><dt class="adm-eyebrow">NISN</dt><dd class="mt-1 text-sm text-slate-700">@if ($canViewSensitive){{ $application->profile?->nisn ?? '-' }}@else<span class="text-slate-400">Disembunyikan</span>@endif</dd></div>
                    <div><dt class="adm-eyebrow">Jenis Kelamin</dt><dd class="mt-1 text-sm text-slate-700">{{ match ($application->profile?->gender) { 'L' => 'Laki-laki', 'P' => 'Perempuan', default => '-' } }}</dd></div>
                    <div><dt class="adm-eyebrow">Agama</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->profile?->religion ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Tempat / Tanggal Lahir</dt><dd class="mt-1 text-sm text-slate-700">@if ($canViewSensitive){{ $application->profile?->birth_place ?? '-' }}, {{ $application->profile?->birth_date?->translatedFormat('d M Y') ?? '-' }}@else<span class="text-slate-400">Disembunyikan</span>@endif</dd></div>
                    <div><dt class="adm-eyebrow">Nomor HP</dt><dd class="mt-1 text-sm text-slate-700">@if ($canViewSensitive){{ $application->profile?->phone ?? $application->user?->nomor_hp ?? '-' }}@else<span class="text-slate-400">Disembunyikan</span>@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="adm-eyebrow">Alamat</dt><dd class="mt-1 text-sm leading-relaxed text-slate-700">@if ($canViewSensitive){{ $application->profile?->address ?? '-' }}@if ($application->profile?->village), Desa {{ $application->profile->village }}@endif @if ($application->profile?->district), Kec. {{ $application->profile->district }}@endif @if ($application->profile?->regency), {{ $application->profile->regency }}@endif @if ($application->profile?->province), {{ $application->profile->province }}@endif @else<span class="text-slate-400">Disembunyikan</span>@endif</dd></div>
                </dl>
                @if ($canVerify)
                    <button type="button" wire:click="openCorrection('profile')" class="adm-btn-ghost adm-btn-sm mt-4">
                        <x-admin.icon name="pencil" class="h-3.5 w-3.5" /> Koreksi Data Pribadi
                    </button>
                @endif
            </x-admin.card>

            <div class="grid gap-6 md:grid-cols-2">
                <x-admin.card title="Pendidikan">
                    <dl class="space-y-3">
                        <div><dt class="adm-eyebrow">Sekolah</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->education?->school_name ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Jenis</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->education?->school_type ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Tahun Lulus</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->education?->graduation_year ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Alamat Sekolah</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->education?->school_address ?? '-' }}</dd></div>
                    </dl>
                    @if ($canVerify)
                        <button type="button" wire:click="openCorrection('education')" class="adm-btn-ghost adm-btn-sm mt-4">
                            <x-admin.icon name="pencil" class="h-3.5 w-3.5" /> Koreksi Data Pendidikan
                        </button>
                    @endif
                </x-admin.card>

                <x-admin.card title="Orang Tua / Wali">
                    <dl class="space-y-3">
                        <div><dt class="adm-eyebrow">Ayah</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->family?->father_name ?? '-' }}</dd><dd class="text-xs text-slate-500">{{ $application->family?->father_occupation ?? '-' }} · {{ $application->family?->father_status === 'deceased' ? 'Meninggal' : 'Masih hidup' }}</dd></div>
                        <div><dt class="adm-eyebrow">Ibu</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->family?->mother_name ?? '-' }}</dd><dd class="text-xs text-slate-500">{{ $application->family?->mother_occupation ?? '-' }} · {{ $application->family?->mother_status === 'deceased' ? 'Meninggal' : 'Masih hidup' }}</dd></div>
                        @if ($application->family?->guardian_name)
                            <div><dt class="adm-eyebrow">Wali</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->family->guardian_name }}</dd><dd class="text-xs text-slate-500">{{ $application->family->guardian_relation ?? '-' }} · {{ $application->family->guardian_phone ?? '-' }}</dd></div>
                        @endif
                    </dl>
                    @if ($canVerify)
                        <button type="button" wire:click="openCorrection('family')" class="adm-btn-ghost adm-btn-sm mt-4">
                            <x-admin.icon name="pencil" class="h-3.5 w-3.5" /> Koreksi Data Keluarga
                        </button>
                    @endif
                </x-admin.card>
            </div>

            <x-admin.card title="Pilihan Pendaftaran">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="adm-eyebrow">Jalur</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->admissionPath?->name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Gelombang</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->admissionWave?->name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Sumber Informasi</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->registrationSourceLabel() }}@if ($application->registration_source_notes) &middot; {{ $application->registration_source_notes }} @endif</dd></div>
                    <div><dt class="adm-eyebrow">Pilihan 1</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->firstChoice?->label() ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Pilihan 2</dt><dd class="mt-1 text-sm text-slate-700">{{ $application->secondChoice?->label() ?? 'Tidak memilih' }}</dd></div>
                    @if ($application->acceptedProgram)
                        <div class="sm:col-span-2 rounded-lg bg-emerald-50 px-4 py-3">
                            <dt class="adm-eyebrow text-emerald-700">Diterima pada</dt>
                            <dd class="mt-1 text-sm font-bold text-emerald-900">{{ $application->acceptedProgram->label() }}</dd>
                        </div>
                    @endif
                </dl>
            </x-admin.card>

            <x-admin.card title="Referensi Internal" subtitle="Diisi petugas PMB bila pendaftar dibawa/direkomendasikan seseorang. Calon mahasiswa tidak mengisi data ini.">
                @if ($application->hasReferrer())
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="adm-eyebrow">Nama Pemberi Referensi</dt><dd class="mt-1 font-semibold text-slate-800">{{ $application->referrer_name }}</dd></div>
                        <div><dt class="adm-eyebrow">Kategori</dt><dd class="mt-1 text-slate-700">{{ $application->referral_category_name ?? $application->referralCategory?->name ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Nomor Kontak</dt><dd class="mt-1 text-slate-700">{{ $application->referrer_identity ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Identitas Internal (NIM/NIP)</dt><dd class="mt-1 text-slate-700">{{ $application->referrer_internal_id ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Dicatat Oleh</dt><dd class="mt-1 text-slate-700">{{ $application->referrerRecorder?->name ?? '-' }}@if ($application->referrer_recorded_at) &middot; {{ $application->referrer_recorded_at->translatedFormat('d M Y H:i') }} @endif</dd></div>
                        <div><dt class="adm-eyebrow">Status Verifikasi Referensi</dt><dd class="mt-1">@if ($application->referrer_verified_at)<x-admin.badge tone="green" dot>Terverifikasi oleh {{ $application->referrerVerifier?->name ?? '-' }}</x-admin.badge>@else<x-admin.badge tone="amber" dot>Belum terverifikasi</x-admin.badge>@endif</dd></div>
                        @if ($application->referrer_notes)
                            <div class="sm:col-span-2"><dt class="adm-eyebrow">Catatan</dt><dd class="mt-1 text-slate-700">{{ $application->referrer_notes }}</dd></div>
                        @endif
                        @if ($application->referralCommission)
                            <div class="sm:col-span-2"><dt class="adm-eyebrow">Komisi Referensi</dt><dd class="mt-1 text-slate-700">Rp {{ number_format((float) $application->referralCommission->amount, 0, ',', '.') }} &middot; {{ $application->referralCommission->status->label() }} <a href="{{ route('admin.referrals.index') }}" class="ml-1 font-semibold text-unmaris-blue hover:underline">Kelola di Referensi & Komisi &rarr;</a></dd></div>
                        @endif
                    </dl>
                @else
                    <p class="text-sm text-slate-500">Belum ada pemberi referensi tercatat untuk pendaftar ini.</p>
                @endif

                @if ($canVerify)
                    @error('referrer') <x-admin.alert type="warning" class="mt-4">{{ $message }}</x-admin.alert> @enderror
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ $application->hasReferrer() ? 'Koreksi Referensi' : 'Catat Pemberi Referensi' }}</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="adm-label" for="referrer-name">Nama Pemberi Referensi</label>
                                <input id="referrer-name" type="text" wire:model="referrerName" class="adm-input">
                                @error('referrerName') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="referral-category">Kategori Pemberi Referensi</label>
                                <select id="referral-category" wire:model="referralCategoryId" class="adm-select">
                                    <option value="">Pilih kategori</option>
                                    @foreach ($referralCategories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('referralCategoryId') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="referrer-identity">Nomor Kontak (opsional)</label>
                                <input id="referrer-identity" type="text" wire:model="referrerIdentity" class="adm-input" placeholder="Contoh: 0812xxxxxxx">
                            </div>
                            <div>
                                <label class="adm-label" for="referrer-internal-id">Identitas Internal / NIM / NIP (opsional)</label>
                                <input id="referrer-internal-id" type="text" wire:model="referrerInternalId" class="adm-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="adm-label" for="referrer-notes">Catatan (opsional)</label>
                                <input id="referrer-notes" type="text" wire:model="referrerNotes" class="adm-input">
                            </div>
                            <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                                <input type="checkbox" wire:model="referrerVerified" class="adm-checkbox">
                                Referensi sudah diverifikasi petugas
                            </label>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" wire:click="saveReferrer" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Simpan Referensi</button>
                            @if ($application->hasReferrer() && $application->referralCommission?->status->value !== 'paid')
                                <button type="button" wire:click="$toggle('showClearReferrer')" class="adm-btn-danger-soft adm-btn-sm">Hapus Referensi</button>
                            @endif
                        </div>
                        @if ($showClearReferrer)
                            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                                <label class="adm-label" for="clear-referrer-reason">Alasan Penghapusan Referensi</label>
                                <input id="clear-referrer-reason" type="text" wire:model="clearReferrerReason" class="adm-input mt-1" placeholder="Wajib diisi dan tercatat di audit log">
                                @error('clearReferrerReason') <span class="adm-error">{{ $message }}</span> @enderror
                                <button type="button" wire:click="clearReferrer" wire:confirm="Hapus referensi ini? Komisi yang belum dibayar akan ikut dibatalkan." class="adm-btn-danger adm-btn-sm mt-2">Konfirmasi Hapus</button>
                            </div>
                        @endif
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Dokumen Pendaftaran" subtitle="Berkas disimpan privat dan hanya dapat diakses petugas berwenang." :padding="false">
                @php
                    $visibleDocuments = $application->status === \App\Enums\ApplicationStatus::Draft
                        ? collect()
                        : $application->documents->where('status', '!=', \App\Enums\DocumentStatus::Draft);
                @endphp
                @if ($visibleDocuments->isEmpty())
                    <x-admin.empty-state icon="document" title="Belum ada dokumen" description="Pendaftar belum mengirimkan dokumen apa pun." />
                @else
                    <div class="overflow-x-auto">
                        <table class="adm-table">
                            <thead class="adm-thead">
                                <tr>
                                    <th class="adm-th">Dokumen</th>
                                    <th class="adm-th">Berkas</th>
                                    <th class="adm-th">Status</th>
                                    <th class="adm-th">Catatan</th>
                                    <th class="adm-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($visibleDocuments as $document)
                                    @php
                                        $versions = $application->documentVersions
                                            ->where('document_requirement_id', $document->document_requirement_id)
                                            ->sortByDesc('version_number');
                                    @endphp
                                    <tr wire:key="document-{{ $document->id }}">
                                        <td class="adm-td">
                                            <p class="font-medium text-slate-800">{{ $document->requirement?->name ?? '-' }}</p>
                                            <p class="text-[11px] text-slate-400">{{ $document->requirement?->is_required ? 'Wajib' : 'Opsional' }}</p>
                                            @if ($versions->isNotEmpty())
                                                <details class="mt-1">
                                                    <summary class="cursor-pointer text-[11px] font-semibold text-unmaris-blue">{{ $versions->count() }} versi tersimpan</summary>
                                                    <ul class="mt-1 space-y-0.5">
                                                        @foreach ($versions as $version)
                                                            <li class="text-[11px] text-slate-500">
                                                                v{{ $version->version_number }} · {{ $version->status->label() }}
                                                                @if ($version->hasFile())
                                                                    · <a href="{{ route('files.document.version', $version) }}" target="_blank" rel="noopener" class="font-semibold text-unmaris-blue hover:underline">lihat</a>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </td>
                                        <td class="adm-td text-xs text-slate-500">
                                            {{ $document->original_name ?? '-' }}
                                            @if ($document->size_kb)
                                                <span class="block text-[11px] text-slate-400">{{ number_format($document->size_kb / 1024, 2) }} MB</span>
                                            @endif
                                        </td>
                                        <td class="adm-td"><x-admin.badge :tone="$document->status->tone()" dot>{{ $document->status->label() }}</x-admin.badge></td>
                                        <td class="adm-td max-w-[180px] text-xs text-slate-500">{{ $document->notes ?? '—' }}</td>
                                        <td class="adm-td text-right">
                                            @if ($document->hasFile() && $canVerifyDocuments)
                                                <a href="{{ route('files.document', $document) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">
                                                    <x-admin.icon name="eye" class="h-3.5 w-3.5" /> Lihat
                                                </a>
                                            @elseif ($document->hasFile())
                                                <span class="text-xs text-slate-400">Terunggah</span>
                                            @else
                                                <span class="text-xs text-slate-400">Belum ada</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($canVerifyDocuments)
                    <div class="border-t border-slate-100 px-5 py-3">
                        <a href="{{ route('admin.documents.index', ['search' => $application->registration_number]) }}" class="text-xs font-semibold text-unmaris-blue hover:underline">Buka antrean verifikasi dokumen &rarr;</a>
                    </div>
                @endif
            </x-admin.card>

            <div class="grid gap-6 md:grid-cols-2">
                <x-admin.card title="Pembayaran">
                    @if ($application->payment)
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Invoice</dt><dd class="font-mono text-xs font-semibold">{{ $application->payment->invoice_number }}</dd></div>
                            @if ($application->payment->receipt_number)
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">No. Kuitansi</dt><dd class="font-mono text-xs font-semibold">{{ $application->payment->receipt_number }}</dd></div>
                            @endif
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nominal</dt><dd class="font-bold">Rp {{ number_format((float) $application->payment->amount, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><x-admin.badge :tone="$application->payment->status->tone()" dot>{{ $application->payment->status->label() }}</x-admin.badge></dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Tanggal bayar</dt><dd>{{ $application->payment->paid_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Rekening</dt><dd class="text-right">{{ $application->payment->method?->name ?? '-' }}</dd></div>
                            @if ($application->payment->verifier)
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Diverifikasi</dt><dd class="text-right">{{ $application->payment->verifier->name }}</dd></div>
                            @endif
                        </dl>
                        @if ($application->payment->rejection_reason)
                            <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">Alasan penolakan: {{ $application->payment->rejection_reason }}</p>
                        @endif

                        @if ($application->paymentSubmissions->isNotEmpty())
                            <div class="mt-4 border-t border-slate-100 pt-3">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Riwayat pengajuan ({{ $application->paymentSubmissions->count() }})</p>
                                <ul class="mt-2 space-y-2">
                                    @foreach ($application->paymentSubmissions as $submission)
                                        <li class="rounded-lg border border-slate-200 px-3 py-2 text-xs" wire:key="payment-submission-{{ $submission->id }}">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-slate-700">Versi {{ $submission->version_number }}</span>
                                                <x-admin.badge :tone="$submission->status->tone()" dot>{{ $submission->status->label() }}</x-admin.badge>
                                            </div>
                                            <p class="mt-1 text-slate-500">
                                                Rp {{ number_format((float) $submission->amount, 0, ',', '.') }}
                                                · {{ $submission->method?->name ?? '-' }}
                                                · {{ $submission->paid_at?->translatedFormat('d M Y') ?? '-' }}
                                            </p>
                                            <p class="text-[11px] text-slate-400">
                                                Diajukan {{ $submission->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                                                @if ($submission->verifier) · diproses {{ $submission->verifier->name }} @endif
                                            </p>
                                            @if ($submission->rejection_reason)
                                                <p class="mt-1 text-red-600">Ditolak: {{ $submission->rejection_reason }}</p>
                                            @endif
                                            @if ($submission->hasProof())
                                                <a href="{{ route('files.payment.submission', $submission) }}" target="_blank" rel="noopener" class="mt-1 inline-block font-semibold text-unmaris-blue hover:underline">Lihat bukti versi {{ $submission->version_number }}</a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($canVerifyPayments)
                            <div class="mt-4 flex flex-wrap gap-2">
                                @if ($application->payment->hasProof())
                                    <a href="{{ route('files.payment', $application->payment) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">Lihat bukti</a>
                                @endif
                                @if ($application->payment->status->value === 'verified' && $application->payment->receipt_number)
                                    <a href="{{ route('admin.payments.receipt', $application->payment) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">Unduh Kuitansi</a>
                                @endif
                                <a href="{{ route('admin.payments.index', ['search' => $application->payment->invoice_number]) }}" class="adm-btn-ghost adm-btn-sm">Antrean pembayaran</a>
                            </div>

                            @if (in_array($application->payment->status->value, ['unpaid', 'rejected']))
                                <div class="mt-4 border-t border-slate-100 pt-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Catat Pembayaran Tunai</p>
                                    <p class="mt-1 text-xs text-slate-500">Nominal mengikuti tagihan resmi: <strong>Rp {{ number_format((float) $application->payment->amount, 0, ',', '.') }}</strong>. Pencatatan langsung melunaskan tagihan dan menerbitkan kuitansi.</p>
                                    @error('cash') <x-admin.alert type="warning" class="mt-2">{{ $message }}</x-admin.alert> @enderror
                                    <div class="mt-3 grid gap-3">
                                        <div>
                                            <label class="adm-label" for="cash-paid-at">Waktu Pembayaran Tunai</label>
                                            <input id="cash-paid-at" type="datetime-local" wire:model="cashPaidAt" class="adm-input">
                                            @error('cashPaidAt') <span class="adm-error">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="adm-label" for="cash-notes">Catatan (opsional)</label>
                                            <input id="cash-notes" type="text" wire:model="cashNotes" class="adm-input" placeholder="Contoh: diterima di sekretariat PMB">
                                        </div>
                                    </div>
                                    <button type="button" wire:click="recordCash" wire:loading.attr="disabled"
                                            wire:confirm="Catat pembayaran tunai sebesar Rp {{ number_format((float) $application->payment->amount, 0, ',', '.') }}? Tagihan akan menjadi lunas dan kuitansi diterbitkan."
                                            class="adm-btn-primary adm-btn-sm mt-3">Catat & Lunaskan Tunai</button>
                                </div>
                            @elseif ($application->payment->status->value === 'verified' && $application->payment->method?->is_cash)
                                <div class="mt-4 border-t border-slate-100 pt-4">
                                    <button type="button" wire:click="$toggle('showCashCancel')" class="adm-btn-danger-soft adm-btn-sm">Batalkan Pembayaran Tunai</button>
                                    @if ($showCashCancel)
                                        <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                                            <label class="adm-label" for="cash-cancel-reason">Alasan Pembatalan</label>
                                            <input id="cash-cancel-reason" type="text" wire:model="cashCancelReason" class="adm-input mt-1" placeholder="Wajib diisi dan tercatat di audit log">
                                            @error('cashCancelReason') <span class="adm-error">{{ $message }}</span> @enderror
                                            <button type="button" wire:click="cancelCash" wire:confirm="Batalkan pembayaran tunai ini? Status tagihan kembali belum dibayar." class="adm-btn-danger adm-btn-sm mt-2">Konfirmasi Pembatalan</button>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif
                    @else
                        <p class="text-sm text-slate-500">Tagihan dibuat setelah calon mahasiswa mengonfirmasi jalur dan program studi pada tahap Mulai Pendaftaran.</p>
                    @endif
                </x-admin.card>

                <x-admin.card title="Hasil Seleksi">
                    @if ($application->selection)
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><x-admin.badge :tone="$application->selection->status->tone()" dot>{{ $application->selection->status->label() }}</x-admin.badge></dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nilai tulis</dt><dd>{{ $application->selection->written_score ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nilai wawancara</dt><dd>{{ $application->selection->interview_score ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nilai akhir</dt><dd class="font-bold">{{ $application->selection->final_score ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Diumumkan</dt><dd>{{ $application->selection->announced_at?->translatedFormat('d M Y H:i') ?? 'Belum' }}</dd></div>
                        </dl>
                        @if ($application->selection->decision_notes)
                            <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $application->selection->decision_notes }}</p>
                        @endif
                    @else
                        <p class="text-sm text-slate-500">Keputusan seleksi belum ditetapkan.</p>
                    @endif
                </x-admin.card>
            </div>

            <x-admin.card title="Riwayat Status" :padding="false">
                @if ($application->statusHistories->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-500">Belum ada riwayat status.</p>
                @else
                    <ol class="divide-y divide-slate-100">
                        @foreach ($application->statusHistories as $history)
                            <li class="flex gap-3 px-5 py-4">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-unmaris-blue"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">{{ $history->stage->label() }}: {{ ucfirst(str_replace('_', ' ', $history->to_status)) }}</p>
                                    @if ($history->notes)<p class="mt-0.5 text-xs text-slate-600">{{ $history->notes }}</p>@endif
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $history->actor?->name ?? 'Sistem' }} · {{ $history->created_at?->translatedFormat('d M Y H:i') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-admin.card>
            <x-admin.card title="Riwayat Koreksi Data" :padding="false">
                @if ($application->dataCorrections->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-500">Belum ada koreksi data resmi.</p>
                @else
                    <ol class="divide-y divide-slate-100">
                        @foreach ($application->dataCorrections as $correction)
                            <li class="px-5 py-4" wire:key="correction-{{ $correction->id }}">
                                <p class="text-sm font-semibold text-slate-800">Koreksi {{ $correctionSectionLabels[$correction->section] ?? ucfirst($correction->section) }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $correction->reason }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $correction->actor?->name ?? 'Sistem' }} · {{ $correction->created_at?->translatedFormat('d M Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Progres Pendaftaran" subtitle="Status seluruh tahapan.">
                <ol class="space-y-3">
                    @foreach ($progress as $item)
                        <li class="flex items-start gap-3">
                            <span @class([
                                'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full',
                                'bg-emerald-100 text-emerald-700' => $item['state'] === 'done',
                                'bg-amber-100 text-amber-700' => $item['state'] === 'action',
                                'bg-slate-100 text-slate-400' => $item['state'] === 'pending',
                            ])>
                                @if ($item['state'] === 'done')
                                    <x-admin.icon name="check" class="h-3.5 w-3.5" />
                                @else
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800">{{ $item['label'] }}</p>
                                <p class="text-xs text-slate-500">{{ $item['hint'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-admin.card>

            <x-admin.card title="Tindakan">
                @if ($canVerify)
                    <p class="text-xs leading-relaxed text-slate-600">
                        Verifikasi hanya dapat dilakukan jika seluruh dokumen wajib disetujui dan pembayaran sudah lunas.
                    </p>
                    <button type="button" wire:click="openVerification" wire:loading.attr="disabled"
                            class="adm-btn-primary mt-4 w-full">
                        <span wire:loading.remove wire:target="openVerification">Verifikasi Sekarang</span>
                        <span wire:loading wire:target="openVerification">Memproses...</span>
                    </button>
                @else
                    <p class="text-xs text-slate-500">Anda tidak memiliki izin verifikasi pendaftaran.</p>
                @endif
            </x-admin.card>

            <x-admin.confirm-modal
                :show="$showingVerification"
                title="Verifikasi Pendaftaran"
                :identity="$application->applicantName().' · '.($application->registration_number ?? '—')"
                consequence="Status pendaftaran akan berubah menjadi Terverifikasi, pendaftar menerima pemberitahuan, dan pendaftaran siap masuk tahap seleksi."
                confirm-label="Verifikasi Pendaftaran"
                confirm-action="confirmVerification"
                close-action="closeVerification"
                error-key="verification"
                :confirm-disabled="! $verificationReadiness['ready']">
                <div class="space-y-1 text-xs leading-relaxed {{ $verificationReadiness['ready'] ? 'text-slate-600' : 'text-amber-700' }}">
                    <p>Pembayaran pendaftaran: <span class="font-semibold">{{ $verificationReadiness['paymentLabel'] }}</span>@if (! $verificationReadiness['paymentVerified']) — belum terverifikasi @endif</p>
                    <p>Dokumen wajib disetujui: <span class="font-semibold">{{ $verificationReadiness['docsApproved'] }}/{{ $verificationReadiness['docsRequired'] }}</span>@if ($verificationReadiness['blockingDocs'] !== '') — belum disetujui: {{ $verificationReadiness['blockingDocs'] }}@endif</p>
                    @if (! $verificationReadiness['ready'])
                        <p class="font-semibold">Prasyarat di atas belum terpenuhi. Verifikasi belum dapat dilakukan sampai pembayaran terverifikasi dan seluruh dokumen wajib disetujui.</p>
                    @endif
                </div>
            </x-admin.confirm-modal>

            <x-admin.card title="Aktivitas">
                @if ($application->activityLogs->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada aktivitas tercatat.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($application->activityLogs->take(10) as $log)
                            <li>
                                <p class="text-xs font-semibold text-slate-700">{{ $log->description ?: $log->action }}</p>
                                @if ($log->action === 'selection.corrected' && isset($log->metadata['before'], $log->metadata['after']))
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        Keputusan: {{ $log->metadata['before']['status'] ?? '-' }} &rarr; {{ $log->metadata['after']['status'] ?? '-' }}
                                        &middot; Nilai akhir: {{ $log->metadata['before']['final_score'] ?? '-' }} &rarr; {{ $log->metadata['after']['final_score'] ?? '-' }}
                                    </p>
                                @endif
                                <p class="text-[11px] text-slate-400">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at?->translatedFormat('d M Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>
        </div>
    </div>

    @if ($showingCorrection)
        {{-- Backdrop mengikuti pola modal admin standar (satu lapisan overlay + blur, panel
             bottom-sheet di mobile dengan scroll internal); klik backdrop menutup modal,
             klik di dalam panel dihentikan agar tidak ikut menutup. --}}
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4" wire:click="closeCorrection" wire:key="correction-modal">
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white p-6 shadow-2xl sm:rounded-2xl" x-on:click.stop>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-unmaris-blue">Koreksi Resmi</p>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">Koreksi {{ $correctionSectionLabels[$correctionSection] ?? ucfirst($correctionSection) }}</h2>
                        <p class="mt-1 text-xs text-slate-500">Perubahan pada data tersimpan pendaftar akan dicatat permanen beserta petugas, waktu, dan alasannya.</p>
                    </div>
                    <button type="button" wire:click="closeCorrection" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                @error('correctionReason') <x-admin.alert type="warning" class="mt-4">{{ $message }}</x-admin.alert> @enderror

                <form wire:submit="saveCorrection" class="mt-5 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($correctionSection === 'profile')
                            <div class="sm:col-span-2"><label class="adm-eyebrow">Nama Lengkap</label><input type="text" wire:model="correctionForm.full_name" value="{{ $correctionForm['full_name'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Email</label><input type="email" wire:model="correctionForm.email" value="{{ $correctionForm['email'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">NIK</label><input type="text" wire:model="correctionForm.nik" value="{{ $correctionForm['nik'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">NISN</label><input type="text" wire:model="correctionForm.nisn" value="{{ $correctionForm['nisn'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Tempat Lahir</label><input type="text" wire:model="correctionForm.birth_place" value="{{ $correctionForm['birth_place'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Tanggal Lahir</label><input type="date" wire:model="correctionForm.birth_date" value="{{ $correctionForm['birth_date'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Jenis Kelamin</label><select wire:model="correctionForm.gender" class="adm-select mt-1"><option value="">-</option><option value="L" @selected(($correctionForm['gender'] ?? '') === 'L')>Laki-laki</option><option value="P" @selected(($correctionForm['gender'] ?? '') === 'P')>Perempuan</option></select></div>
                            <div><label class="adm-eyebrow">Agama</label><input type="text" wire:model="correctionForm.religion" value="{{ $correctionForm['religion'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Nomor HP</label><input type="text" wire:model="correctionForm.phone" value="{{ $correctionForm['phone'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Kode Pos</label><input type="text" wire:model="correctionForm.postal_code" value="{{ $correctionForm['postal_code'] ?? '' }}" class="adm-input mt-1"></div>
                            <div class="sm:col-span-2"><label class="adm-eyebrow">Alamat</label><textarea wire:model="correctionForm.address" rows="2" class="adm-input mt-1">{{ $correctionForm['address'] ?? '' }}</textarea></div>
                            <div><label class="adm-eyebrow">Desa/Kelurahan</label><input type="text" wire:model="correctionForm.village" value="{{ $correctionForm['village'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Kecamatan</label><input type="text" wire:model="correctionForm.district" value="{{ $correctionForm['district'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Kabupaten/Kota</label><input type="text" wire:model="correctionForm.regency" value="{{ $correctionForm['regency'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Provinsi</label><input type="text" wire:model="correctionForm.province" value="{{ $correctionForm['province'] ?? '' }}" class="adm-input mt-1"></div>
                        @elseif ($correctionSection === 'education')
                            <div class="sm:col-span-2"><label class="adm-eyebrow">Nama Sekolah</label><input type="text" wire:model="correctionForm.school_name" value="{{ $correctionForm['school_name'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Jenis Sekolah</label><input type="text" wire:model="correctionForm.school_type" value="{{ $correctionForm['school_type'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Tahun Lulus</label><input type="number" wire:model="correctionForm.graduation_year" value="{{ $correctionForm['graduation_year'] ?? '' }}" class="adm-input mt-1"></div>
                            <div class="sm:col-span-2"><label class="adm-eyebrow">Alamat Sekolah</label><input type="text" wire:model="correctionForm.school_address" value="{{ $correctionForm['school_address'] ?? '' }}" class="adm-input mt-1"></div>
                        @else
                            <div><label class="adm-eyebrow">Nama Ayah</label><input type="text" wire:model="correctionForm.father_name" value="{{ $correctionForm['father_name'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Status Ayah</label><select wire:model="correctionForm.father_status" class="adm-select mt-1"><option value="alive" @selected(($correctionForm['father_status'] ?? 'alive') === 'alive')>Masih hidup</option><option value="deceased" @selected(($correctionForm['father_status'] ?? '') === 'deceased')>Meninggal</option></select></div>
                            <div><label class="adm-eyebrow">NIK Ayah</label><input type="text" wire:model="correctionForm.father_nik" value="{{ $correctionForm['father_nik'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Pendidikan Ayah</label><input type="text" wire:model="correctionForm.father_education" value="{{ $correctionForm['father_education'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Pekerjaan Ayah</label><input type="text" wire:model="correctionForm.father_occupation" value="{{ $correctionForm['father_occupation'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Nama Ibu</label><input type="text" wire:model="correctionForm.mother_name" value="{{ $correctionForm['mother_name'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Status Ibu</label><select wire:model="correctionForm.mother_status" class="adm-select mt-1"><option value="alive" @selected(($correctionForm['mother_status'] ?? 'alive') === 'alive')>Masih hidup</option><option value="deceased" @selected(($correctionForm['mother_status'] ?? '') === 'deceased')>Meninggal</option></select></div>
                            <div><label class="adm-eyebrow">NIK Ibu</label><input type="text" wire:model="correctionForm.mother_nik" value="{{ $correctionForm['mother_nik'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Pendidikan Ibu</label><input type="text" wire:model="correctionForm.mother_education" value="{{ $correctionForm['mother_education'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Pekerjaan Ibu</label><input type="text" wire:model="correctionForm.mother_occupation" value="{{ $correctionForm['mother_occupation'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Nama Wali</label><input type="text" wire:model="correctionForm.guardian_name" value="{{ $correctionForm['guardian_name'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Hubungan Wali</label><input type="text" wire:model="correctionForm.guardian_relation" value="{{ $correctionForm['guardian_relation'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Telepon Wali</label><input type="text" wire:model="correctionForm.guardian_phone" value="{{ $correctionForm['guardian_phone'] ?? '' }}" class="adm-input mt-1"></div>
                            <div><label class="adm-eyebrow">Pekerjaan Wali</label><input type="text" wire:model="correctionForm.guardian_occupation" value="{{ $correctionForm['guardian_occupation'] ?? '' }}" class="adm-input mt-1"></div>
                        @endif
                    </div>

                    <div>
                        <label class="adm-eyebrow">Alasan koreksi (wajib)</label>
                        <textarea wire:model="correctionReason" rows="2" class="adm-input mt-1" placeholder="Contoh: perbaikan NIK sesuai KTP terbaru."></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeCorrection" class="adm-btn-secondary">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="adm-btn-primary">
                            <span wire:loading.remove wire:target="saveCorrection">Simpan Koreksi</span>
                            <span wire:loading wire:target="saveCorrection">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
