<?php

namespace App\Livewire\Admin;

use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Models\StudyProgram;
use App\Services\AcademicYearContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render()
    {
        $context = app(AcademicYearContext::class);
        $base = $context->apply(Pendaftar::query());

        // Ringkasan utama (scoped ke tahun akademik aktif).
        $totalPendaftar = (clone $base)->count();
        $menungguVerifikasi = (clone $base)->where('status_pendaftaran', 'submit')->count();
        $sudahLulus = (clone $base)->where('status_pendaftaran', 'lulus')->count();
        $menungguPembayaran = (clone $base)->where('status_pembayaran', 'menunggu_verifikasi')->count();
        $belumBayar = (clone $base)->where('status_pembayaran', 'belum_bayar')->count();
        $lunas = (clone $base)->where('status_pembayaran', 'lunas')->count();
        $tersinkron = (clone $base)->where('is_synced', true)->count();

        // Distribusi status pendaftaran untuk pipeline.
        $statusBreakdown = (clone $base)
            ->select('status_pendaftaran', DB::raw('count(*) as total'))
            ->groupBy('status_pendaftaran')
            ->pluck('total', 'status_pendaftaran');

        $pipeline = collect(['draft', 'submit', 'verifikasi', 'lulus', 'gagal', 'perbaikan'])
            ->mapWithKeys(fn ($status) => [$status => (int) ($statusBreakdown[$status] ?? 0)]);

        // Peminat program studi (6 teratas).
        $statsProdi = (clone $base)
            ->whereNotNull('pilihan_prodi_1')
            ->where('pilihan_prodi_1', '!=', '')
            ->select('pilihan_prodi_1', DB::raw('count(*) as total'))
            ->groupBy('pilihan_prodi_1')
            ->orderByDesc('total')
            ->take(6)
            ->get();

        $prodiTeratas = (int) ($statsProdi->max('total') ?? 0);

        // Distribusi jalur pendaftaran.
        $jalurStats = (clone $base)
            ->select('jalur_pendaftaran', DB::raw('count(*) as total'))
            ->groupBy('jalur_pendaftaran')
            ->orderByDesc('total')
            ->get();

        // Tren pendaftaran 7 hari terakhir.
        $tren = collect(range(6, 0))->map(function ($daysAgo) use ($base) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d M'),
                'total' => (clone $base)->whereDate('created_at', $date->toDateString())->count(),
            ];
        });

        $trenMax = max(1, (int) $tren->max('total'));

        $terbaru = (clone $base)
            ->with(['user', 'gelombang'])
            ->latest()
            ->take(8)
            ->get();

        // -----------------------------------------------------------------
        // Work queue: actual, actionable counts scoped to the current
        // academic year and filtered by the signed-in role.
        // -----------------------------------------------------------------
        $role = auth()->user()?->role;
        $canPayment = in_array($role, ['admin', 'keuangan'], true);
        $canAcademic = in_array($role, ['admin', 'akademik'], true);

        $queueCounts = [
            'baru' => (clone $base)->where('status_pendaftaran', 'submit')->count(),
            'perbaikan' => (clone $base)->where('status_pendaftaran', 'perbaikan')->count(),
            'berkas_siap' => (clone $base)->where('status_pendaftaran', 'submit')->where('status_pembayaran', 'lunas')->count(),
            'ujian_belum_jadwal' => (clone $base)->whereIn('status_pendaftaran', ['submit', 'verifikasi'])->whereNull('jadwal_ujian')->count(),
            'ujian_belum_nilai' => (clone $base)->whereNotNull('jadwal_ujian')->where('nilai_ujian', '<=', 0)->count(),
            'wawancara_belum_jadwal' => (clone $base)->whereIn('status_pendaftaran', ['verifikasi', 'lulus'])->whereNull('jadwal_wawancara')->count(),
            'hasil_belum' => (clone $base)->where('status_pendaftaran', 'verifikasi')->where('nilai_ujian', '>', 0)->where('is_locked', false)->count(),
            'lulus_belum_sync' => (clone $base)->where('status_pendaftaran', 'lulus')->where('is_synced', false)->count(),
            'bayar_menunggu' => (clone $base)->where('status_pembayaran', 'menunggu_verifikasi')->count(),
            'bayar_masalah' => (clone $base)->whereIn('status_pembayaran', ['ditolak', 'perlu_perbaikan', 'reject'])->count(),
            'belum_bayar' => (clone $base)->where('status_pembayaran', 'belum_bayar')->count(),
        ];

        $workQueue = [];

        if ($canAcademic) {
            $workQueue[] = [
                'label' => 'Pendaftaran baru',
                'description' => 'Pendaftar berstatus submit yang belum diperiksa.',
                'count' => $queueCounts['baru'],
                'href' => route('admin.pendaftar.index', ['filterStatus' => 'submit']),
                'icon' => 'user-plus',
                'tone' => 'blue',
            ];
            $workQueue[] = [
                'label' => 'Berkas perlu perbaikan',
                'description' => 'Dokumen ditolak dan menunggu unggahan ulang.',
                'count' => $queueCounts['perbaikan'],
                'href' => route('admin.pendaftar.index', ['filterStatus' => 'perbaikan']),
                'icon' => 'document',
                'tone' => 'orange',
            ];
            $workQueue[] = [
                'label' => 'Berkas siap divalidasi',
                'description' => 'Sudah lunas dan menunggu verifikasi dokumen.',
                'count' => $queueCounts['berkas_siap'],
                'href' => route('admin.pendaftar.index', ['filterStatus' => 'submit', 'filterPembayaran' => 'lunas']),
                'icon' => 'document-check',
                'tone' => 'blue',
            ];
            $workQueue[] = [
                'label' => 'Belum dijadwalkan ujian',
                'description' => 'Peserta yang belum memiliki jadwal ujian.',
                'count' => $queueCounts['ujian_belum_jadwal'],
                'href' => route('admin.seleksi.index', ['filterStatus' => 'belum_jadwal']),
                'icon' => 'calendar',
                'tone' => 'amber',
            ];
            $workQueue[] = [
                'label' => 'Ujian menunggu penilaian',
                'description' => 'Sudah dijadwalkan tetapi nilai belum diisi.',
                'count' => $queueCounts['ujian_belum_nilai'],
                'href' => route('admin.seleksi.index', ['filterStatus' => 'sudah_jadwal']),
                'icon' => 'clipboard',
                'tone' => 'amber',
            ];
            $workQueue[] = [
                'label' => 'Belum dijadwalkan wawancara',
                'description' => 'Peserta yang belum memiliki jadwal wawancara.',
                'count' => $queueCounts['wawancara_belum_jadwal'],
                'href' => route('admin.wawancara.index', ['filterStatus' => 'belum_jadwal']),
                'icon' => 'microphone',
                'tone' => 'violet',
            ];
            $workQueue[] = [
                'label' => 'Hasil seleksi belum ditetapkan',
                'description' => 'Nilai sudah ada tetapi keputusan belum final.',
                'count' => $queueCounts['hasil_belum'],
                'href' => route('admin.pendaftar.index', ['filterStatus' => 'verifikasi']),
                'icon' => 'academic-cap',
                'tone' => 'blue',
            ];
            $workQueue[] = [
                'label' => 'Lulus, belum sinkron SIAKAD',
                'description' => 'Pendaftar lulus yang belum dikirim ke SIAKAD.',
                'count' => $queueCounts['lulus_belum_sync'],
                'href' => route('admin.pendaftar.index', ['filterStatus' => 'lulus', 'filterSync' => '0']),
                'icon' => 'server',
                'tone' => 'slate',
            ];
        }

        if ($canPayment) {
            $workQueue[] = [
                'label' => 'Pembayaran menunggu verifikasi',
                'description' => 'Bukti transfer yang belum diperiksa.',
                'count' => $queueCounts['bayar_menunggu'],
                'href' => route('admin.pendaftar.index', ['filterPembayaran' => 'menunggu_verifikasi']),
                'icon' => 'banknotes',
                'tone' => 'amber',
            ];
            $workQueue[] = [
                'label' => 'Pembayaran bermasalah',
                'description' => 'Ditolak atau perlu perbaikan bukti.',
                'count' => $queueCounts['bayar_masalah'],
                'href' => route('admin.pendaftar.index', ['filterPembayaran' => 'ditolak']),
                'icon' => 'alert',
                'tone' => 'red',
            ];
            $workQueue[] = [
                'label' => 'Belum membayar',
                'description' => 'Pendaftar yang belum memiliki pembayaran sah.',
                'count' => $queueCounts['belum_bayar'],
                'href' => route('admin.pendaftar.index', ['filterPembayaran' => 'belum_bayar']),
                'icon' => 'receipt',
                'tone' => 'slate',
            ];
        }

        return view('livewire.admin.dashboard', [
            'totalPendaftar' => $totalPendaftar,
            'menungguVerifikasi' => $menungguVerifikasi,
            'sudahLulus' => $sudahLulus,
            'menungguPembayaran' => $menungguPembayaran,
            'belumBayar' => $belumBayar,
            'lunas' => $lunas,
            'tersinkron' => $tersinkron,
            'pipeline' => $pipeline,
            'statsProdi' => $statsProdi,
            'prodiTeratas' => $prodiTeratas,
            'jalurStats' => $jalurStats,
            'tren' => $tren,
            'trenMax' => $trenMax,
            'terbaru' => $terbaru,
            'workQueue' => $workQueue,
            'totalProdi' => StudyProgram::count(),
            'gelombangAktif' => Gelombang::aktifSaatIni(),
            'contextLabel' => $context->label(),
        ]);
    }
}
