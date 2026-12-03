<div class="adm-page">
    <x-admin.page-header eyebrow="Keuangan" title="Pembayaran & Keuangan"
        subtitle="Rekap penerimaan biaya pendaftaran dan verifikasi bukti pembayaran.">
        <x-slot:actions>
            <button type="button" onclick="window.print()" class="adm-btn-secondary">
                <x-admin.icon name="printer" class="h-4 w-4" />
                Cetak laporan
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat label="Total Pemasukan" :value="'Rp ' . number_format($summary['total_uang_masuk'], 0, ',', '.')"
            icon="banknotes" tone="green"
            :hint="'Periode ' . \Carbon\Carbon::parse($startDate)->format('d M') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d M Y')" />

        <x-admin.stat label="Potensi Pemasukan" :value="'Rp ' . number_format($summary['potensi_uang'], 0, ',', '.')"
            icon="clock" tone="yellow" hint="Menunggu verifikasi bukti bayar" />

        <x-admin.stat label="Jumlah Transaksi" :value="number_format($summary['jumlah_transaksi'], 0, ',', '.')"
            icon="receipt" tone="blue" hint="Total data dengan interaksi pembayaran" />
    </div>

    <section class="adm-card">
        <div class="adm-toolbar">
            <div class="grid w-full gap-2 sm:grid-cols-2 lg:flex lg:w-auto lg:items-end">
                <div>
                    <label class="adm-label">Dari tanggal</label>
                    <input type="date" wire:model.live="startDate" class="adm-input">
                </div>
                <div>
                    <label class="adm-label">Sampai tanggal</label>
                    <input type="date" wire:model.live="endDate" class="adm-input">
                </div>
                <div class="sm:col-span-2 lg:w-48">
                    <label class="adm-label">Status bayar</label>
                    <select wire:model.live="filterStatus" class="adm-select">
                        <option value="">Semua status</option>
                        <option value="lunas">Lunas</option>
                        <option value="menunggu_verifikasi">Menunggu verifikasi</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
            </div>
            <div class="sm:ml-auto">
                <span class="adm-chip">
                    Nominal per pendaftar: Rp {{ number_format($nominal, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th">Tanggal</th>
                        <th class="adm-th">Pendaftar</th>
                        <th class="adm-th">Nominal</th>
                        <th class="adm-th text-center">Status</th>
                        <th class="adm-th text-center">Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($transaksi as $trx)
                        <tr class="adm-tr">
                            <td class="adm-td whitespace-nowrap text-slate-600">
                                {{ $trx->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="adm-td">
                                <a href="{{ route('admin.pendaftar.show', $trx->id) }}"
                                    class="font-semibold text-slate-900 hover:text-unmaris-blue">
                                    {{ $trx->user->name ?? '-' }}
                                </a>
                                <p class="text-[11px] text-slate-400">ID #{{ $trx->id }}</p>
                            </td>
                            <td class="adm-td whitespace-nowrap font-medium text-slate-700">
                                Rp {{ number_format($nominal, 0, ',', '.') }}
                            </td>
                            <td class="adm-td text-center">
                                <x-admin.status type="pembayaran" :value="$trx->status_pembayaran" />
                            </td>
                            <td class="adm-td text-center">
                                @if ($trx->bukti_pembayaran)
                                    <a href="{{ route('pembayaran.bukti', $trx) }}" target="_blank"
                                        class="adm-link text-xs">Lihat</a>
                                @else
                                    <span class="text-slate-300">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="banknotes" title="Belum ada transaksi"
                                    description="Tidak ada data pembayaran pada periode dan filter yang dipilih." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transaksi->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">{{ $transaksi->links() }}</div>
        @endif
    </section>
</div>
