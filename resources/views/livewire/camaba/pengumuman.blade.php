<!-- Pengumuman - Sudah diformat total, tanpa emoji, shadow-neo, gradient, bounce -->
<div class="py-8 font-sans bg-white max-w-5xl mx-auto px-6">

    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-black text-indigo-600 uppercase tracking-tight">
            Pengumulan Seleksi
        </h1>
    </div>

    @if ($pendaftar->status_pendaftaran == 'lulus')
    <div class="bg-white border border-indigo-200 rounded-2xl p-8 mb-8">
        <div class="mb-6">
            <span class="text-3xl font-black text-indigo-400">✅</span>
            <h2 class="text-2xl font-black text-indigo-200 mb-4">SELAMAT! ANDA DITERIMA</h2>
        </div>

        <p class="text-lg text-gray-400 mb-6 max-w-2xl mx-auto">
            Selamat datang di keluarga besar <span class="text-indigo-300">Universitas Stella Maris Sumba</span>. Perjalanan masa depanmu dimulai hari ini!
        </p>

        <div class="bg-gray-50 border rounded-xl p-6 mb-8 max-w-md mx-auto">
            <p class="text-sm font-bold text-gray-400 uppercase">Diterima pada Program Studi:</p>
            <p class="text-2xl font-black text-indigo-300 mt-1">{{ $pendaftar->prodi_diterima }}</p>
        </div>

        <div>
            <a href="{{ route('camaba.pengumuman.cetak') }}"
                class="bg-indigo-600 text-white font-black py-3 px-8 rounded-lg border-2 border-indigo-200 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider flex items-center justify-center gap-2">
                Download Surat Keterangan Lulus (PDF)
            </a>
        </div>
    </div>

    @elseif($pendaftar->status_pendaftaran == 'gagal')
    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
        <h1 class="text-2xl font-black text-gray-500 mb-4 uppercase">Mohon Maaf</h1>
        <p class="text-lg font-bold text-gray-400 mb-6">
            Berdasarkan hasil seleksi, Anda dinyatakan <span class="text-red-400 underline">TIDAK LULUS</span> seleksi masuk UNMARIS tahun ini.
        </p>
        <p class="text-gray-300">Jangan patah semangat. Masih banyak jalan menuju kesuksesan!</p>
    </div>

    @else
    <div class="bg-white border border-indigo-200 rounded-2xl p-8 text-center">
        <div class="text-3xl mb-4">⏳</div>
        <h1 class="text-2xl font-black text-indigo-400 mb-4 uppercase">Sedang Diproses</h1>
        <p class="text-lg font-bold text-gray-400 mb-2">
            Data pendaftaran Anda sedang dalam tahap verifikasi oleh Panitia PMB.
        </p>
        <p class="text-sm bg-gray-100 inline-block px-3 py-1 rounded text-gray-400 font-bold border border-gray-200">
            Status Saat Ini: {{ strtoupper($pendaftar->status_pendaftaran) }}
        </p>
    </div>
    @endif

</div>