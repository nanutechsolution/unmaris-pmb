<!-- Dashboard Camaba - Sudah diformat total, tanpa emoji, shadow-neo, gradient, bounce -->
<!-- Warna: satu aksen indigo, kuning HANYA untuk status Menunggu/draft/rejected -->

<div class="py-4 font-sans">
    <div class="max-w-7xl mx-auto">
        
        <!-- FLASH ALERTS -->
        @if (session('message'))
        <div class="mb-4 rounded-xl border-l-4 border-indigo-400 bg-indigo-50 text-indigo-300 p-3 animate-fade-in-up">
            ✅ {{ session('message') }}
        </div>
        @endif
        
        @if (session('error'))
        <div class="mb-4 rounded-xl border-l-4 border-red-400 bg-red-50 text-red-300 p-3 animate-fade-in-up">
            ❌ {{ session('error') }}
        </div>
        @endif
        
        @if (session('warning'))
        <div class="mb-4 rounded-xl border-l-4 border-amber-400 bg-amber-50 text-amber-300 p-3 animate-fade-in-up">
            ⚠️ {{ session('warning') }}
        </div>
        @endif
        
        @if (session('success'))
        <div class="mb-4 rounded-xl border-l-4 border-indigo-400 bg-indigo-50 text-indigo-300 p-3 animate-fade-in-up">
            ✅ {{ session('success') }}
        </div>
        @endif
        <!-- END FLASH ALERTS -->
        
        <!-- LOGIKA PENUNTUN (NEXT STEP INTELLIGENCE) -->
        @php
            $nextStepTitle = '';
            $nextStepDesc = '';
            $nextStepRoute = '';
            $nextStepBtn = '';
            $showNextStep = false;
            
            // Default Style (Normal)
            $cardColor = 'indigo-500'; 
            $textColor = 'text-white';
            $btnColor = 'bg-white text-indigo-500';

            // Cek Detail Penolakan Dokumen & Alasan
            $docRejected = false;
            $rejectionDetails = []; // Array untuk menyimpan detail alasan
            
            if($pendaftar && !empty($pendaftar->doc_status)) {
                foreach($pendaftar->doc_status as $key => $status) {
                    if(isset($status['status']) && $status['status'] == 'rejected') {
                        $docRejected = true;
                        $labels = ['ktp' => 'KTP', 'akta' => 'Akta', 'ijazah' => 'Ijazah', 'transkrip' => 'Transkrip', 'beasiswa' => 'Berkas Beasiswa'];
                        $label = $labels[$key] ?? ucfirst($key);
                        $reason = $status['reason'] ?? 'Tidak valid';
                        
                        // Format pesan: "KTP (Alasan: Foto buram)"
                        $rejectionDetails[] = "<strong>{$label}</strong>: {$reason}";
                    }
                }
            }

            // --- LOGIKA PRIORITAS STATUS (URUTAN PENTING) ---

            if (!$pendaftar) {
                // 1. Belum Daftar
                $showNextStep = true;
                $nextStepTitle = 'Langkah 1: Lengkapi Formulir';
                $nextStepDesc = 'Anda belum mengisi biodata. Silakan isi formulir pendaftaran untuk memulai proses seleksi.';
                $nextStepRoute = route('camaba.formulir');
                $nextStepBtn = 'LANJUTKEN PENGISIAN';

            } elseif ($pendaftar->status_pembayaran == 'ditolak') {
                // 2. PEMBAYARAN DITOLAK (URGENT)
                $showNextStep = true;
                $cardColor = 'red-500'; 
                $textColor = 'text-white';
                $btnColor = 'bg-white text-red-500';
                $nextStepTitle = 'BUKTI BAYAR DITOLAK';
                $nextStepDesc = 'Admin menolak bukti transfer Anda. Mohon cek kembali nominal atau kejelasan foto, lalu unggah ulang.';
                $nextStepRoute = route('camaba.pembayaran');
                $nextStepBtn = 'UNGGAH ULANG BUKTI';

            } elseif ($pendaftar->status_pendaftaran == 'perbaikan') {
                // 3. STATUS PERBAIKAN / REVISI (URGENT)
                $showNextStep = true;
                $cardColor = 'red-500';
                $textColor = 'text-white';
                $btnColor = 'bg-white text-red-500';
                $nextStepTitle = 'REVISI DOKUMEN DIPERLUKAN';
                
                // Tampilkan list alasan jika ada
                if (!empty($rejectionDetails)) {
                    $nextStepDesc = "Mohon perbaiki dokumen berikut:<br><ul class='list-disc ml-5 mt-1 text-sm'>" . implode('', array_map(fn($i) => "<li>$i</li>", $rejectionDetails)) . "</ul><br>Silakan unggah ulang di menu Formulir.";
                } else {
                    $nextStepDesc = "Terdapat kesalahan pada data/berkas Anda. Silakan periksa menu Formulir untuk detail perbaikan.";
                }

                $nextStepRoute = route('camaba.formulir');
                $nextStepBtn = 'PERBAIKI & UNGGAH ULANG';

            } elseif ($pendaftar->status_pendaftaran == 'draft') {
                // 4. STATUS DRAFT
                $showNextStep = true;
                $cardColor = 'indigo-500';
                $nextStepTitle = 'Formulir Belum Final';
                $nextStepDesc = 'Data Anda masih tersimpan sebagai DRAFT. Lengkapi semua data lalu klik "Simpan Permanen" agar bisa diperiksa Admin.';
                $nextStepRoute = route('camaba.formulir');
                $nextStepBtn = 'LANJUTKEN PENGISIAN';

            } elseif ($pendaftar->status_pendaftaran == 'submit' && $pendaftar->status_pembayaran == 'belum_bayar') {
                // 5. Belum Bayar
                $showNextStep = true;
                $cardColor = 'amber-500';
                $nextStepTitle = 'Langkah 2: Pembayaran';
                $nextStepDesc = 'Data tersimpan! Segera lakukan pembayaran biaya pendaftaran agar berkas Anda diproses admin.';
                $nextStepRoute = route('camaba.pembayaran');
                $nextStepBtn = 'BAYAR SEKARANG';

            } elseif ($pendaftar->status_pembayaran == 'menunggu_verifikasi') {
                // 6. Menunggu Verifikasi Admin
                $showNextStep = true;
                $cardColor = 'indigo-500';
                $nextStepTitle = 'Sedang Diverifikasi';
                $nextStepDesc = 'Bukti pembayaran Anda sudah diterima. Mohon tunggu 1x24 jam untuk verifikasi Admin.';
                $nextStepRoute = '#';
                $nextStepBtn = '';

            } elseif ($pendaftar->status_pembayaran == 'lunas' && !$pendaftar->jadwal_ujian && !$pendaftar->jadwal_wawancara && $pendaftar->nilai_ujian == 0 && $pendaftar->status_pendaftaran != 'lulus' && $pendaftar->status_pendaftaran != 'gagal' && !$docRejected) {
                // 7. Menunggu Jadwal
                $showNextStep = true;
                $cardColor = 'green-300';
                $nextStepTitle = 'Menunggu Jadwal Ujian';
                $nextStepDesc = 'Pembayaran & Berkas Lunas! Saat ini Panitia sedang mengatur jadwal ujian seleksi untuk Anda. Cek berkala.';
                $nextStepRoute = '#';
                $nextStepBtn = '';

            } elseif ($pendaftar->jadwal_ujian && $pendaftar->nilai_ujian == 0) {
                // 8. Cetak Kartu & Ujian
                $showNextStep = true;
                $nextStepTitle = 'Langkah 3: Cetak Kartu Ujian';
                $nextStepDesc = 'Jadwal ujian telah keluar! Silakan cetak kartu ujian dan bawa saat pelaksanaan tes.';
                $nextStepRoute = route('camaba.cetak-kartu');
                $nextStepBtn = 'CETAK KARTU';
                $cardColor = 'indigo-500';

            } elseif ($pendaftar->status_pendaftaran == 'lulus') {
                // 9. Lulus
                $showNextStep = true;
                $nextStepTitle = 'SELAMAT! ANDA LULUS';
                $nextStepDesc = 'Selamat bergabung di UNMARIS. Silakan unduh Surat Keterangan Lulus (LoA) di menu Pengumuman.';
                $nextStepRoute = route('camaba.pengumuman');
                $nextStepBtn = 'LIHAT PENGUMUMAN';
                $cardColor = 'green-500';
                $textColor = 'text-white';
                
            } elseif ($pendaftar->status_pendaftaran == 'gagal') {
                // 10. Gagal
                $showNextStep = true;
                $nextStepTitle = 'HASIL SELEKSI';
                $nextStepDesc = 'Mohon maaf, Anda belum lulus seleksi tahap ini. Tetap semangat!';
                $nextStepRoute = '#';
                $nextStepBtn = '';
                $cardColor = 'gray-300';
            }
        @endphp

        <!-- 🔥 ACTION CARD UTAMA -->
        @if($showNextStep)
        <div class="rounded-2xl p-6 mb-8 bg-indigo-50 border-2 border-indigo-200 relative overflow-hidden">
            <!-- Dekorasi Background -->
            <div class="absolute top-0 right-0 w-24 h-24 bg-white opacity-10 rounded-full blur-xl -mr-8 -mt-8"></div>
            
            <div class="flex items-center gap-4 relative z-10 w-full">
                <div class="bg-white text-indigo-300 p-2 rounded-full border-2 border-indigo-200 text-xl">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                </div>
                <div>
                    <h3 class="font-black text-2xl uppercase leading-none mb-1">{{ $nextStepTitle }}</h3>
                    <!-- Render HTML deskripsi (untuk list error) -->
                    <div class="font-bold opacity-90 text-sm md:text-base leading-snug">
                        {!! $nextStepDesc !!}
                    </div>
                </div>
            </div>
            
            @if($nextStepBtn)
            <div class="w-full md:w-auto mt-4 relative z-10">
                <a href="{{ $nextStepRoute }}" class="bg-indigo-600 text-white font-black py-3 px-8 rounded-lg border-2 border-indigo-500 shadow-sm hover:shadow-none hover:translate-x-1 hover:translate-y-1 transition-all uppercase tracking-wider">
                    {{ $nextStepBtn }}
                </a>
            </div>
            @endif
        </div>
        @endif

        <!-- HERO WELCOME (Status Sekunder) -->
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

        <!-- JADWAL SAYA (Hanya muncul jika sudah ada jadwal) -->
        @if($pendaftar && ($pendaftar->jadwal_ujian || $pendaftar->jadwal_wawancara))
        <div class="mb-8">
            <h3 class="font-black text-lg text-indigo-500 mb-4 uppercase">Jadwal Saya</h3>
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

        <!-- MAIN MENU GRID (SHORTCUTS) -->
        <h3 class="font-black text-lg text-indigo-500 mb-4 uppercase">Menu Cepat</h3>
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
                         <div class="absolute top-2 right-2 text-indigo-500 font-black text-xs">MODE EDIT</div>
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

        <!-- DATA BIODATA RINGKAS -->
        @if($pendaftar && $pendaftar->status_pendaftaran !== 'lulus' && $pendaftar->status_pendaftaran !== 'gagal')
        <div class="mb-8 max-w-2xl mx-auto">
            <h3 class="font-black text-lg text-indigo-500 mb-4 uppercase">Biodata Saya</h3>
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

    </div>
</div>