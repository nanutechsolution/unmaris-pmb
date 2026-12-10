<div class="adm-page">
    <x-admin.page-header title="Verifikasi Dokumen" eyebrow="Administrasi" subtitle="Periksa keabsahan berkas yang diunggah calon mahasiswa.">
        <x-slot:actions>
            @if (auth()->user()->hasPermission(\App\Enums\Permission::ApplicationsViewAny))
                <a href="{{ route('admin.dashboard') }}" class="adm-btn-secondary"><x-admin.icon name="home" class="h-4 w-4" /> Dashboard</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('review') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[240px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau nomor pendaftaran..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-48">
                <select wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-56">
                <select wire:model.live="requirement" class="adm-select">
                    <option value="">Semua dokumen</option>
                    @foreach ($requirements as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($documents->isEmpty())
            <x-admin.empty-state icon="document-check" title="Tidak ada dokumen" description="Belum ada berkas yang cocok dengan filter saat ini." />
            <div class="px-5 pb-5 text-center">
                <button type="button" wire:click="clearFilters" class="adm-btn-secondary adm-btn-sm">Atur Ulang Filter</button>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($documents as $document)
                    <div class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center" wire:key="doc-{{ $document->id }}">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-admin.icon name="document" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $document->requirement?->name ?? 'Dokumen' }}</p>
                                    <x-admin.badge :tone="$document->status->tone()" dot>{{ $document->status->label() }}</x-admin.badge>
                                </div>
                                @if ($document->application)
                                    <p class="mt-0.5 text-xs text-slate-500"><a href="{{ route('admin.applications.show', $document->application) }}?tab=dokumen" class="font-medium text-slate-700 hover:text-unmaris-blue hover:underline">{{ $document->application->user?->name ?? '-' }} · {{ $document->application->registration_number ?? '-' }}</a></p>
                                @else
                                    <p class="mt-0.5 text-xs text-slate-500">- · -</p>
                                @endif
                                <p class="text-[11px] text-slate-400">{{ $document->original_name }} · {{ $document->size_kb ? number_format($document->size_kb / 1024, 2).' MB' : '-' }} · {{ $document->uploaded_at?->translatedFormat('d M Y H:i') }}</p>
                                @php($queueAssignment = $document->application?->staffAssignments->first(fn ($assignment) => $assignment->task_type === \App\Enums\AssignmentTaskType::DocumentVerification))
                                @if ($queueAssignment)
                                    <p class="mt-0.5 text-[11px] {{ $queueAssignment->due_at?->isPast() ? 'font-semibold text-red-600' : 'text-slate-400' }}">Penanggung jawab: {{ $queueAssignment->user?->name ?? '-' }}@if ($queueAssignment->due_at) · Tenggat {{ $queueAssignment->due_at->translatedFormat('d M Y') }}@endif</p>
                                @endif
                                @if ($document->status === \App\Enums\DocumentStatus::Pending && $document->uploaded_at)
                                    <p class="mt-0.5 text-[11px] font-medium text-amber-600">Menunggu sejak {{ $document->uploaded_at->translatedFormat('d M Y') }} ({{ $document->uploaded_at->diffForHumans(null, true) }})</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($document->hasFile())
                                <a href="{{ route('files.document', $document) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">
                                    <x-admin.icon name="eye" class="h-3.5 w-3.5" /> Lihat Berkas
                                </a>
                            @endif
                            @if ($document->status === \App\Enums\DocumentStatus::Pending && auth()->user()->can('verify', $document))
                                <button type="button" wire:click="openReview({{ $document->id }}, 'approved')" class="adm-btn-primary adm-btn-sm">Setujui</button>
                                @can('documents.reject')
                                    <button type="button" wire:click="openReview({{ $document->id }}, 'rejected')" class="adm-btn-danger-soft adm-btn-sm">Tolak</button>
                                @endcan
                            @elseif ($document->verifier)
                                <span class="text-[11px] text-slate-400">oleh {{ $document->verifier->name }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $documents->links() }}</div>
        @endif
    </x-admin.card>

    @if ($reviewing)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4" wire:key="review-modal">
            <div class="w-full max-w-lg overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $decision === 'approved' ? 'Setujui Dokumen' : 'Tolak Dokumen' }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $reviewing->requirement?->name }} · {{ $reviewing->application?->user?->name }}</p>
                    </div>
                    <button type="button" wire:click="closeReview" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 px-5 py-4">
                    @error('review') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
                    @if ($reviewing->hasFile())
                        <a href="{{ route('files.document', $reviewing) }}" target="_blank" rel="noopener" class="inline-flex text-xs font-semibold text-unmaris-blue hover:underline">Buka berkas di tab baru &rarr;</a>
                    @endif
                    <div>
                        <label class="adm-label" for="review-notes">{{ $decision === 'rejected' ? 'Alasan Penolakan' : 'Catatan (opsional)' }}</label>
                        <textarea id="review-notes" rows="3" wire:model="notes" class="adm-textarea" placeholder="{{ $decision === 'rejected' ? 'Jelaskan bagian yang perlu diperbaiki...' : 'Catatan untuk pendaftar...' }}"></textarea>
                        @error('notes') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeReview" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="confirmReview" wire:loading.attr="disabled"
                            class="{{ $decision === 'approved' ? 'adm-btn-primary' : 'adm-btn-danger' }}">
                        {{ $decision === 'approved' ? 'Setujui Dokumen' : 'Tolak Dokumen' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
