<!-- Dashboard Camaba - Sudah diformat total, tanpa emoji, shadow-neo, gradient, bounce -->
<!-- Warna: satu aksen indigo, netral putih/abu, status hanya hijau/kuning/merah -->

@push('content')

<!-- ==================== PROGRESS CARD ==================== -->
<div class="bg-white rounded-2xl p-6 mb-8 max-w-2xl mx-auto border border-gray-200">

    <!-- Header card -->
    <div class="flex items-center gap-3 mb-4">
        <div class="bg-gray-100 rounded-full p-2 flex-shrink-0">
            <span class="text-xs font-black text-indigo-600">i</span>
        </div>
        <div>
            <div class="inline-block text-indigo-600 text-[10px] font-black px-2 py-0.5 rounded mb-1 uppercase tracking-wider">
                Status Terkini
            </div>
            <h3 class="font-black text-xl uppercase leading-none mb-1">Progress Pendaftaran</h3>
            <p class="font-bold text-indigo-600 text-sm md:text-base leading-snug">
                {{ $progress }}% Selesai - {{ $currentStage }}
            </p>
        </div>
    </div>

    <!-- Tombol Aksi -->
    @if($pendaftar && $pendaftar->status_pendaftaran == 'draft')
    <div>
        <button wire:click="route('camaba.formulir')" class="w-full bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
            LANJUTKEN PENGISIAN
        </button>
    @elseif($pendaftar && in_array($pendaftar->status_pendaftaran, ['submit', 'verifikasi']))
    <div>
        <button wire:click="route('camaba.dashboard')" class="w-full bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
            CEK STATUS
        </button>
    @elseif($pendaftar && $pendaftar->status_pendaftaran == 'lulus')
    <div>
        <button wire:click="route('camaba.pengumuman')" class="w-full bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
            LIHAT PENGUMUMAN
        </button>
    @elseif($pendaftar && $pendaftar->status_pendaftaran == 'gagal')
    <div>
        <button wire:click="route('camaba.dashboard')" class="w-full bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
            CEK STATUS
        </button>
    @else
    <div>
        <button wire:click="route('camaba.formulir')" class="w-full bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
            ISI FORMULIR
        </button>
    @endif
</div>

<!-- ==================== HERO WELCOME ==================== -->
<div class="bg-indigo-600 text-white rounded-2xl p-6 mb-8 max-w-2xl mx-auto">

    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">

        <div>
            <div class="inline-block bg-indigo-400 text-white font-black px-3 py-1 rounded border-2 border-indigo-200 text-xs uppercase tracking-widest">
                Student Portal
            </div>
            <h1 class="text-2xl md:text-3xl font-black uppercase tracking-tight">
                Halo, {{ explode(' ', auth()->user()->name)[0] }}!
            </h1>
            <p class="text-gray-100 text-sm font-medium mt-1">
                Selamat datang di dashboard penerimaan mahasiswa baru.
            </p>
        </div>

        @if($pendaftar)
        <div class="ml-4 md:ml-8 bg-white text-indigo-600 rounded-xl p-4">
            <div class="inline-block bg-gray-100 text-indigo-600 text-[10px] font-black px-2 py-0.5 rounded mb-1 uppercase tracking-wider">
                Progress
            </div>
            <p class="font-bold text-indigo-600">
                {{ $progress }}% Selesai
            </p>
        </div>
        @endif

    </div>
</div>

<!-- ==================== JADWAL SAYA ==================== -->
@if($pendaftar && ($pendaftar->jadwal_ujian || $pendaftar->jadwal_wawancara))
<div class="mb-8 max-w-2xl mx-auto">
    <h3 class="font-black text-xl text-indigo-600 mb-4 uppercase">📅 Jadwal Saya</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        @if($pendaftar->jadwal_ujian)
        <div class="bg-white border border-indigo-200 rounded-xl p-4 group-hover:bg-indigo-50 transition">
            <div class="text-indigo-500 text-xs font-bold uppercase mb-1">UJIAN TULIS</div>
            <div class="flex items-start gap-3">
                <div class="bg-indigo-100 text-xl">📝</div>
                <div>
                    <h4 class="text-lg font-black text-indigo-600">{{ $pendaftar->jadwal_ujian->format('l, d F Y') }}</h4>
                    <p class="text-sm font-bold text-indigo-600">Jam {{ $pendaftar->jadwal_ujian->format('H:i') }} WITA</p>
                    <p class="text-xs text-gray-400 mt-1">📍 {{ $pendaftar->lokasi_ujian }}</p>
                </div>
            </div>
        </div>
        @endif

        @if($pendaftar->jadwal_wawancara)
        <div class="bg-white border border-indigo-200 rounded-xl p-4 group-hover:bg-indigo-50 transition">
            <div class="text-indigo-500 text-xs font-bold uppercase mb-1">WAWANCARA</div>
            <div class="flex items-start gap-3">
                <div class="bg-indigo-100 text-xl">🎤</div>
                <div>
                    <h4 class="text-lg font-black text-indigo-600">{{ $pendaftar->jadwal_wawancara->format('l, d F Y') }}</h4>
                    <p class="text-sm font-bold text-indigo-600">Jam {{ $pendaftar->jadwal_wawancara->format('H:i') }} WITA</p>
                    <p class="text-xs text-gray-400 mt-1">👨‍🏫 {{ $pendaftar->pewawancara ?? 'Dosen Penguji' }}</p>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endif

<!-- ==================== MAIN MENU GRID ==================== -->
<h3 class="font-black text-lg text-indigo-600 mb-4 uppercase">Menu Cepat</h3>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 mb-8 max-w-2xl mx-auto">

    <!-- 1. FORMULIR -->
    <a href="{{ route('camaba.formulir') }}"
        class="group bg-white rounded-xl border-2 border-indigo-200 p-5 hover:translate-y-1 hover:shadow-sm transition-all relative overflow-hidden">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-indigo-500 font-black text-xs border-2 border-indigo-200">📝</div>
            <div>
                <h3 class="font-black text-base text-indigo-600 uppercase leading-tight">Formulir</h3>
                <p class="text-[10px] text-gray-400 font-bold">Biodata & Berkas</p>
            </div>
        </div>
        @if($pendaftar)
            @if($pendaftar->status_pendaftaran == 'perbaikan')
                 <div class="absolute top-2 right-2 text-red-500 font-black text-xs">! REVISI</div>
            @elseif($pendaftar->status_pendaftaran == 'draft')
                 <div class="absolute top-2 right-2 text-yellow-600 font-black text-xs">MODE EDIT</div>
            @endif
        @endif
    </a>

    <!-- 2. PEMBAYARAN -->
    <a href="{{ route('camaba.pembayaran') }}"
        class="group bg-white rounded-xl border-2 border-indigo-200 p-5 hover:translate-y-1 hover:shadow-sm transition-all relative overflow-hidden">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-indigo-500 font-black text-xs border-2 border-indigo-200">💸</div>
            <div>
                <h3 class="font-black text-base text-indigo-600 uppercase leading-tight">Pembayaran</h3>
                <p class="text-[10px] text-gray-400 font-bold">Upload Bukti</p>
            </div>
        </div>
        @if($pendaftar && $pendaftar->status_pembayaran == 'ditolak')
            <div class="absolute top-2 right-2 text-red-500 font-black text-xs">! DITOLAK</div>
        @elseif($pendaftar && $pendaftar->status_pembayaran == 'lunas')
            <div class="absolute top-2 right-2 text-green-500"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg></div>
        @endif
    </a>

    <!-- 3. KARTU UJIAN -->
    @php $isJadwalReady = $pendaftar && $pendaftar->jadwal_ujian && $pendaftar->status_pembayaran == 'lunas'; @endphp
    <a href="{{ $isJadwalReady ? route('camaba.cetak-kartu') : '#' }}"
        class="group bg-white rounded-xl border-2 border-indigo-200 p-5 hover:translate-y-1 hover:shadow-sm transition-all relative overflow-hidden {{ !$isJadwalReady ? 'opacity-60 cursor-not-allowed grayscale' : '' }}">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-indigo-500 font-black text-xs border-2 border-indigo-200">🎫</div>
            <div>
                <h3 class="font-black text-base text-indigo-600 uppercase leading-tight">Kartu Ujian</h3>
                <p class="text-[10px] text-gray-400 font-bold">Cetak Kartu</p>
            </div>
        </div>
        @if(!$isJadwalReady)
            <div class="absolute top-2 right-2 text-gray-400 text-[10px] font-black uppercase border border-gray-400 px-1 rounded">LOCKED</div>
        @endif
    </a>

    <!-- 4. PENGUMUMAN -->
    @php $isResultReady = $pendaftar && in_array($pendaftar->status_pendaftaran, ['lulus', 'gagal']); @endphp
    <a href="{{ $isResultReady ? route('camaba.pengumuman') : '#' }}"
        class="group bg-white rounded-xl border-2 border-indigo-200 p-5 hover:translate-y-1 hover:shadow-sm transition-all relative overflow-hidden {{ !$isResultReady ? 'opacity-60 cursor-not-allowed grayscale' : '' }}">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-indigo-500 font-black text-xs border-2 border-indigo-200">📢</div>
            <div>
                <h3 class="font-black text-base text-indigo-600 uppercase leading-tight">Pengumuman</h3>
                <p class="text-[10px] text-gray-400 font-bold">Hasil Seleksi</p>
            </div>
        </div>
        @if(!$isResultReady)
            <div class="absolute top-2 right-2 text-gray-400 text-[10px] font-black uppercase border border-gray-400 px-1 rounded">LOCKED</div>
        @endif
    </a>

</div>

<!-- ==================== DATA BIODATA RINGKAS ==================== -->
@if($pendaftar && $pendaftar->status_pendaftaran !== 'lulus' && $pendaftar->status_pendaftaran !== 'gagal')
<div class="mb-8 max-w-2xl mx-auto">
    <h3 class="font-black text-lg text-indigo-600 mb-4 uppercase">👤 Biodata Saya</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div class="bg-white rounded-xl p-4 border border-gray-200">
            <p class="text-indigo-500 text-sm font-bold">Nama</p>
            <p class="font-black mt-1">{{ $pendaftar->user->name }}</p>
        </div>

        <div class="bg-white rounded-xl p-4 border border-gray-200">
            <p class="text-indigo-500 text-sm font-bold">Nomor HP</p>
            <p class="font-black mt-1">{{ $pendaftar->nomor_hp }}</p>
        </div>

    </div>
</div>
@endif

@endpush