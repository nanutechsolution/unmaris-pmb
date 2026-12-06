@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman notifikasi" class="flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-300" aria-disabled="true">Sebelumnya</span>
        @else
            <button type="button" wire:click="previousPage" aria-label="Halaman sebelumnya"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Sebelumnya
            </button>
        @endif

        <span class="text-xs font-medium text-slate-500">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage" aria-label="Halaman berikutnya"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Berikutnya
            </button>
        @else
            <span class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-300" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
