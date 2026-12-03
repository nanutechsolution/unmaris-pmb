<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PendaftarExport;
use App\Http\Controllers\Controller;
use App\Mail\PmbNotification;
use App\Models\Pendaftar;
use App\Services\Logger;
use App\Services\SiakadSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;

class PendaftarController extends Controller
{
    public function dashboard()
    {
        $context = app(\App\Services\AcademicYearContext::class);

        $totalPendaftar = $context->apply(Pendaftar::query())->count();
        $menungguVerifikasi = $context->apply(Pendaftar::query())
            ->where('status_pendaftaran', 'submit')->count();
        $sudahLulus = $context->apply(Pendaftar::query())
            ->where('status_pendaftaran', 'lulus')->count();

        $statsProdi = $context->apply(Pendaftar::query())
            ->select('pilihan_prodi_1', DB::raw('count(*) as total'))
            ->groupBy('pilihan_prodi_1')
            ->orderByDesc('total')
            ->get();

        $terbaru = $context->apply(Pendaftar::with('user'))->latest()->take(5)->get();

        return view('livewire.admin.dashboard', compact(
            'totalPendaftar',
            'menungguVerifikasi',
            'sudahLulus',
            'statsProdi',
            'terbaru'
        ));
    }

    public function index()
    {
        return view('admin.pendaftar-list');
    }

    public function show($id)
    {
        $pendaftar = Pendaftar::with('user')->findOrFail($id);

        // Authorization: Only admins, assigned akademik, or the owner can view
        $this->authorize('view', $pendaftar);

        return view('admin.pendaftar-detail', compact('pendaftar'));
    }

    // --- FUNGSI UPDATE STATUS (FIXED) ---
    public function updateStatus(Request $request, $id)
    {
        // 1. Ambil Data Dulu dengan authorization
        $pendaftar = Pendaftar::findOrFail($id);
        $this->authorize('manageSelection', $pendaftar);
        $oldStatus = $pendaftar->status_pendaftaran;

        // 2. Ambil status dari input
        $newStatus = $request->status;

        // Fallback: Jika input kosong tapi tombol "Verifikasi" diklik (biasanya value 'verifikasi')
        if (! $newStatus) {
            return back()->with('error', 'Gagal: Status tidak terkirim dari formulir.');
        }

        // 3. Validasi Manual (Lebih fleksibel)
        $allowedStatuses = ['verifikasi', 'lulus', 'gagal', 'submit', 'draft'];
        if (! in_array($newStatus, $allowedStatuses)) {
            return back()->with('error', 'Status tidak valid: '.$newStatus);
        }

        // 4. Cek Syarat Khusus (Jika ingin meluluskan)
        if ($newStatus == 'lulus') {
            if ($pendaftar->status_pembayaran !== 'lunas') {
                return back()->with('error', 'Gagal: Mahasiswa belum lunas pembayaran!');
            }
            if ($pendaftar->nilai_ujian <= 0) {
                return back()->with('error', 'Gagal: Nilai ujian pendaftar belum diinput.');
            }
            if ($pendaftar->is_locked) {
                return back()->with('error', 'Gagal: Keputusan sudah final dan terkunci.');
            }
        }

        // 5. UPDATE LANGSUNG KE DATABASE (Bypass Model/Eloquent Issues)
        // Kita gunakan Query Builder 'update' agar lebih pasti tereksekusi
        Pendaftar::where('id', $id)->update([
            'status_pendaftaran' => $newStatus,
            'updated_at' => now(), // Update timestamp manual
        ]);

        // 6. Kirim Email Notifikasi (Jika Lulus)
        if ($newStatus == 'lulus') {
            try {
                Mail::to($pendaftar->user->email)->send(new PmbNotification(
                    $pendaftar->user,
                    'Hasil Seleksi PMB',
                    'SELAMAT! ANDA LULUS 🎉',
                    'Selamat bergabung dengan UNMARIS. Anda dinyatakan lulus seleksi. Silakan unduh Surat Kelulusan (LoA) di Dashboard.',
                    'UNDUH SURAT',
                    route('camaba.pengumuman'),
                    'success'
                ));
            } catch (\Exception $e) {
                Logger::record('ERROR', 'Email Notification', "Gagal kirim email lulus ke #{$id}: ".$e->getMessage());
            }
        }

        // 7. Catat Log
        Logger::record(
            'UPDATE',
            'Verifikasi Pendaftar',
            "Admin mengubah status pendaftar #{$pendaftar->id} ({$pendaftar->user->name}) dari $oldStatus menjadi ".$newStatus
        );

        return back()->with('success', 'Status pendaftaran BERHASIL diperbarui menjadi '.strtoupper($newStatus));
    }

    public function verifyPayment(Request $request, $id)
    {
        $pendaftar = Pendaftar::findOrFail($id);

        // Authorization: Only keuangan or admin can verify payment
        $this->authorize('verifyPayment', $pendaftar);

        $request->validate([
            'status_bayar' => 'required|in:belum_bayar,menunggu_verifikasi,lunas,ditolak,perlu_perbaikan,reject',
        ]);

        $pendaftar->status_pembayaran = $request->status_bayar;
        $pendaftar->save();

        Logger::record(
            'UPDATE',
            'Keuangan #'.$pendaftar->id,
            'Memverifikasi pembayaran menjadi: '.$request->status_bayar
        );

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function export()
    {
        $context = app(\App\Services\AcademicYearContext::class);

        return Excel::download(
            new PendaftarExport($context->current()),
            'data_pendaftar_unmaris_'.date('Y-m-d').'.xlsx'
        );
    }

    public function pushToSiakad($id)
    {
        $service = new SiakadSyncService;

        // Authorization: Only akademik or admin can sync to SIAKAD
        $this->authorize('syncToSiakad', $pendaftar = Pendaftar::with('user')->findOrFail($id));

        // Use service for transactional sync with retry logic and idempotency
        return $service->syncPendaftar($pendaftar->id);
    }

    public function lulusPilihan(Request $request, $id)
    {
        $pendaftar = Pendaftar::findOrFail($id);

        // Authorization: Only akademik or admin can change selection status
        $this->authorize('manageSelection', $pendaftar);

        if ($pendaftar->status_pembayaran !== 'lunas') {
            return back()->with('error', 'Gagal: Pendaftar belum lunas pembayaran.');
        }

        if ($pendaftar->nilai_ujian <= 0) {
            return back()->with('error', 'Gagal: Nilai ujian pendaftar belum diinput.');
        }

        if ($pendaftar->is_locked) {
            return back()->with('error', 'Data sudah dikunci. Kelulusan bersifat final.');
        }

        $request->validate([
            'pilihan' => 'required|in:1,2',
        ]);

        $prodi = $request->pilihan == 1
            ? $pendaftar->pilihan_prodi_1
            : $pendaftar->pilihan_prodi_2;

        if (! $prodi) {
            return back()->with('error', 'Pilihan prodi tidak valid.');
        }

        $pendaftar->status_pendaftaran = 'lulus';
        $pendaftar->prodi_diterima = $prodi;
        $pendaftar->is_locked = true;
        $pendaftar->save();

        return back()->with('success', 'Mahasiswa dinyatakan LULUS di '.$prodi);
    }

    public function simpanRekomendasi(Request $request, $id)
    {
        $request->validate([
            'rekomendasi_prodi' => 'nullable|string',
            'catatan_seleksi' => 'nullable|string',
        ]);

        $pendaftar = Pendaftar::findOrFail($id);

        // Authorization: Only akademik or admin can save recommendations
        $this->authorize('manageSelection', $pendaftar);

        if ($pendaftar->status_pendaftaran === 'lulus') {
            return back()->with('error', 'Data sudah final dan tidak dapat diubah.');
        }

        $pendaftar->rekomendasi_prodi = $request->rekomendasi_prodi;
        $pendaftar->catatan_seleksi = $request->catatan_seleksi;
        $pendaftar->save();

        return back()->with('success', 'Rekomendasi & catatan seleksi berhasil disimpan.');
    }

    public function lulusRekomendasi($id)
    {
        $pendaftar = Pendaftar::findOrFail($id);

        // Authorization: Only akademik or admin can finalize via rekomendasi
        $this->authorize('manageSelection', $pendaftar);

        if ($pendaftar->status_pembayaran !== 'lunas') {
            return back()->with('error', 'Gagal: Pendaftar belum lunas pembayaran.');
        }

        if ($pendaftar->nilai_ujian <= 0) {
            return back()->with('error', 'Gagal: Nilai ujian pendaftar belum diinput.');
        }

        if (! $pendaftar->rekomendasi_prodi) {
            return back()->with('error', 'Tidak ada rekomendasi prodi.');
        }

        $pendaftar->status_pendaftaran = 'lulus';
        $pendaftar->prodi_diterima = $pendaftar->rekomendasi_prodi;
        $pendaftar->is_locked = true;
        $pendaftar->save();

        return back()->with('success', 'Pendaftar diluluskan sesuai rekomendasi prodi.');
    }
}
