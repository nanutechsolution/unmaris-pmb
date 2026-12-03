<?php

namespace App\Livewire\Admin;

use App\Models\Pendaftar;
use App\Notifications\Admin\PaymentStatusNotification; // Wajib untuk fitur upload
use App\Services\Logger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads; // Wajib untuk menghapus file lama

class PaymentVerifier extends Component
{
    use WithFileUploads;

    public $pendaftar;

    public $reject_reason = '';

    // Properti baru untuk menampung file upload dari admin
    public $new_proof;

    public function mount(Pendaftar $pendaftar)
    {
        Gate::authorize('view', $pendaftar);

        $this->pendaftar = $pendaftar;
    }

    /**
     * Payment mutations are reserved for finance and the super admin.
     * Academic staff can view the payment card read-only.
     */
    private function authorizeFinance(): void
    {
        Gate::authorize('verifyPayment', $this->pendaftar);
    }

    /**
     * 1. Verifikasi Transfer (Approve)
     */
    public function approve()
    {
        $this->authorizeFinance();

        if (! $this->pendaftar->bukti_pembayaran) {
            session()->flash('error', 'Tidak ada bukti pembayaran untuk diverifikasi.');

            return;
        }

        $this->updateStatus('lunas', 'Memverifikasi Transfer LUNAS');
        session()->flash('success', 'Pembayaran berhasil diverifikasi.');
    }

    /**
     * 2. Terima Tunai (Manual Cash)
     */
    public function payCash()
    {
        $this->authorizeFinance();

        $this->updateStatus('lunas', 'Menerima Pembayaran TUNAI');
        session()->flash('success', 'Pembayaran Tunai tercatat. Status: LUNAS.');
    }

    /**
     * 3. Upload Bukti oleh Admin (Bypass)
     */
    public function uploadProof()
    {
        $this->authorizeFinance();

        $this->validate([
            'new_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'new_proof.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'new_proof.mimes' => 'Format file harus JPG, PNG, atau PDF.',
            'new_proof.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        // Hapus file lama dari Storage jika ada, agar tidak memenuhi disk server
        if ($this->pendaftar->bukti_pembayaran) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($this->pendaftar->bukti_pembayaran)) {
                    Storage::disk($disk)->delete($this->pendaftar->bukti_pembayaran);
                }
            }
        }

        // Simpan file baru di disk privat
        $path = $this->new_proof->store('uploads/pembayaran', 'local');

        $this->pendaftar->bukti_pembayaran = $path;
        $this->pendaftar->save();

        $this->new_proof = null; // Kosongkan state file

        // Karena Admin yang mengunggah, kita asumsikan sudah dicek keabsahannya, jadi langsung Lunas
        $this->updateStatus('lunas', 'Admin mengunggah bukti dan memverifikasi LUNAS');

        session()->flash('success', 'Bukti berhasil diunggah oleh Admin dan status otomatis menjadi LUNAS.');
    }

    /**
     * 4. Tolak Pembayaran (Reject)
     */
    public function reject($reason = null)
    {
        $this->authorizeFinance();

        $this->reject_reason = $reason ?? 'Bukti pembayaran tidak terbaca atau tidak sesuai.';

        $this->updateStatus('ditolak', 'Menolak bukti pembayaran', $this->reject_reason);

        session()->flash('error', 'Pembayaran ditolak. Pendaftar diminta upload ulang.');
    }

    /**
     * Helper Method untuk Update & Notify (Best Practice)
     * Memastikan data konsisten di payment, status_trackings, dan pendaftar.
     */
    private function updateStatus($status, $logTitle, $reason = null)
    {
        // Gunakan DB transaction agar seluruh update sinkron atau rollback jika gagal
        DB::transaction(function () use ($status) {
            // 1. Update payment table (status di level transaksi keuangan)
            if ($this->pendaftar->payment) {
                $this->pendaftar->payment->update([
                    'status_pembayaran' => $status,
                ]);
            }

            // 2. Update status_trackings table (status di level tracking sistem)
            if ($this->pendaftar->statusTracking) {
                $this->pendaftar->statusTracking->update([
                    'status_pembayaran' => $status,
                ]);
            }

            // 3. Update pendaftar bridge column (status di level formulir pendaftar)
            // NOTE: Harus pakai property assignment (bukan update() array),
            // karena 'status_pembayaran' ada di $guarded pada model Pendaftar
            // sehingga update() array akan SILENTLY DISCARD field tersebut.
            $this->pendaftar->status_pembayaran = $status;
            $this->pendaftar->save();
        });

        Logger::record('UPDATE', 'Keuangan', "$logTitle: {$this->pendaftar->user->name}");

        // KIRIM NOTIFIKASI (WA & EMAIL)
        try {
            $this->pendaftar->user->notify(new PaymentStatusNotification(
                $this->pendaftar->user->name,
                $status,
                $reason
            ));
        } catch (\Exception $e) {
            // Catat error notifikasi tapi jangan gagalkan proses utama
            \Illuminate\Support\Facades\Log::error('Gagal kirim notifikasi pembayaran: '.$e->getMessage());
        }

        // Redirect kembali ke halaman asal agar UI terupdate secara total.
        // Fallback keeps the action safe when no Referer header is present.
        return redirect(request()->header('Referer') ?: route('admin.pendaftar.show', $this->pendaftar->id));
    }

    public function render()
    {
        return view('livewire.admin.payment-verifier');
    }
}
