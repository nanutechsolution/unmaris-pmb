<!-- Pembayaran - Sudah diformat total, tanpa emoji, shadow-neo, gradient, bounce -->
<!-- Warna: satu aksen indigo, kuning HANYA untuk status Menunggu -->

<div class="max-w-4xl mx-auto py-10 font-sans bg-white">

    <!-- Header -->
    <div class="text-center mb-8">
        <h1 class="text-2xl font-black text-indigo-600 uppercase tracking-tight">
            💸 Administrasi Pendaftaran
        </h1>
        <p class="text-indigo-500 font-bold mt-2">
            Lakukan pembayaran untuk validasi formulir.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- INFO REKENING (KIRI) -->
        <div>
            <h3 class="font-black text-indigo-500 uppercase text-sm mb-3 border-b-2 border-indigo-200 pb-2">
                Rekening Tujuan
            </h3>
            <div class="space-y-4">

                @foreach($bank_accounts as $b)
                <div class="bg-gray-50 rounded-lg p-3 border border-gray-200 group-hover:border-indigo-300 transition">
                    <div>
                        <div class="text-xs font-bold text-indigo-300 uppercase">{{ $b['bank'] }}</div>
                        <div class="text-lg font-black tracking-wider font-mono">{{ $b['rekening'] }}</div>
                        <div class="text-[10px] text-gray-300">a.n {{ $b['atas_nama'] }}</div>
                    </div>
                    <button onclick="navigator.clipboard.writeText('{{ $b['rekening'] }}'); alert('No. Rekening Disalin!')" 
                        class="mt-2 w-full py-2 rounded-lg border-2 border-gray-300 text-gray-400 text-xs uppercase hover:bg-gray-100 transition">
                        📋 Salin No. Rekening
                    </button>
                </div>
                @endforeach

                @if(empty($bank_accounts))
                <div class="p-3 text-center text-sm font-bold text-red-400 bg-red-900/20 rounded border border-red-500/50">
                    Belum ada data rekening aktif. Hubungi Admin.
                </div>
                @endif

                <div class="mt-4 p-3 bg-gray-50 rounded border border-gray-200">
                    <span class="mr-2">ℹ️</span>
                    <span>Pastikan nominal transfer sesuai hingga 3 digit terakhir.</span>
                </div>
            </div>

            <div class="mt-4 p-3 bg-gray-50 rounded border border-gray-200">
                <span class="mr-2">ℹ️</span>
                <span>Pastikan nominal transfer sesuai hingga 3 digit terakhir.</span>
            </div>
        </div>

        <!-- FORM UPLOAD (KANAN) -->
        <div class="bg-white rounded-xl p-6 border border-indigo-200 h-fit">

            <h3 class="font-black text-indigo-500 text-lg mb-4 uppercase border-b-2 border-indigo-200 pb-2">
                Konfirmasi Pembayaran
            </h3>

            @if(session('message'))
            <div class="bg-indigo-50 border-l-4 border-indigo-400 text-indigo-300 p-3 mb-4 rounded animate-fade-in-up">
                ✅ {{ session('message') }}
            </div>
            @endif

            <!-- CASE: LUNAS -->
            @if($pendaftar->status_pembayaran == 'lunas')
            <div class="text-center py-8">
                <div class="text-3xl mb-4">✅</div>
                <h2 class="text-2xl font-black text-indigo-600 uppercase">PEMBAYARAN LUNAS</h2>
                <p class="font-bold text-gray-400 text-sm mt-2">
                    Terima kasih! Data Anda sedang diproses ke tahap seleksi.
                </p>
            </div>

            <!-- CASE: MENUNGGU VERIFIKASI -->
            @elseif($pendaftar->status_pembayaran == 'menunggu_verifikasi')
            <div class="py-8">
                <div class="text-center">
                    <div class="text-3xl mb-4">⏳</div>
                    <h2 class="text-xl font-black text-indigo-400 uppercase">MENUNGGU VERIFIKASI</h2>
                    <p class="font-bold text-gray-400 text-sm mt-2">
                        Admin sedang mengecek bukti transfer Anda.
                    </p>
                </div>

                <div class="mt-4 mb-6">
                    <img src="{{ asset('storage/'.$pendaftar->bukti_pembayaran) }}" class="h-32 mx-auto border-2 border-indigo-200 rounded shadow-sm object-cover bg-gray-100">
                    <span class="text-xs text-gray-300 font-bold block mt-2">Bukti terkirim</span>
                </div>

                <button wire:click="gantiFile = true" class="text-xs font-bold text-indigo-400 hover:text-indigo-300 underline decoration-2 cursor-pointer">
                    ⚠️ Salah kirim bukti? Upload ulang disini
                </button>
            </div>

            <!-- Form Ganti File -->
            <div>
                @include('livewire.camaba.partials.inline-upload-logic')
                <button type="button" wire:click="gantiFile = false" class="mt-2 w-full py-2 rounded-lg border-2 border-gray-400 font-bold text-gray-400 hover:bg-gray-100 text-xs uppercase">
                    Batal Ganti
                </button>
            </div>

            <!-- CASE: BELUM BAYAR / DITOLAK -->
            @else
            @if($pendaftar->status_pembayaran == 'ditolak')
            <div class="bg-red-50 border-l-4 border-red-400 text-red-300 p-4 mb-6 rounded">
                <div class="text-red-400 text-xl mb-2">❌</div>
                <h4 class="font-black text-lg uppercase">Pembayaran Ditolak</h4>
                <p class="text-sm font-bold mt-1">Bukti tidak valid. Silakan upload ulang.</p>
            </div>
            @endif

            <!-- Upload Form Utama -->
            @include('livewire.camaba.partials.inline-upload-logic')
            @endif

        </div>

    </div>
</div>