<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Pendaftar;
use Illuminate\Support\Facades\DB;
use App\Exports\ReferralExport;
use App\Exports\ReferralDetailExport;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ReferralReport extends Component
{
    use WithPagination;

    public $search = '';
    public $filterSumber = '';
    public $rewardPerSiswa = 100000;

    // --- PROPERTI UNTUK MODAL DETAIL ---
    public $showDetailModal = false;
    public $detailList = [];
    public $detailReferrerName = '';
    public $detailReferrerHp = '';

    // --- SECURITY CHECK SAAT HALAMAN DIMUAT ---
    public function mount()
    {
        // Pastikan hanya role 'admin' atau 'keuangan' yang bisa akses
        if (!in_array(Auth::user()->role, ['admin', 'keuangan'])) {
            abort(403, 'Akses Ditolak. Halaman ini khusus Admin/Keuangan.');
        }
    }
    
    public function render()
    {
        $context = app(\App\Services\AcademicYearContext::class);

        // 1. Query Utama untuk Tabel (Paginated)
        $referrals = $context->apply(Pendaftar::query())
            ->select(
                'nama_referensi',
                'nomor_hp_referensi',
                'sumber_informasi',
                DB::raw('count(*) as total_rekrut')
            )
            ->whereNotNull('nama_referensi')
            ->where('nama_referensi', '!=', '')
            ->where(function ($q) {
                $q->where('nama_referensi', 'like', '%' . $this->search . '%')
                    ->orWhere('nomor_hp_referensi', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterSumber, function ($q) {
                $q->where('sumber_informasi', $this->filterSumber);
            })
            ->groupBy('nama_referensi', 'nomor_hp_referensi', 'sumber_informasi')
            ->orderByDesc('total_rekrut')
            ->paginate(15);

        // 2. Statistik Total
        $totalReferral = $context->apply(Pendaftar::query())
            ->whereNotNull('nama_referensi')->where('nama_referensi', '!=', '')->count();

        // 3. FIX: Top Referrer Sejati (Query Terpisah)
        // Mengambil ranking 1 tertinggi tanpa terpengaruh pagination tabel
        $realTopReferral = $context->apply(Pendaftar::query())
            ->select('nama_referensi', DB::raw('count(*) as total_rekrut'))
            ->whereNotNull('nama_referensi')
            ->where('nama_referensi', '!=', '')
            ->when($this->filterSumber, function ($q) {
                // Tetap menghormati filter sumber jika dipilih
                $q->where('sumber_informasi', $this->filterSumber);
            })
            ->groupBy('nama_referensi', 'nomor_hp_referensi') // Grouping konsisten dengan tabel
            ->orderByDesc('total_rekrut')
            ->first();

        return view('livewire.admin.referral-report', [
            'referrals' => $referrals,
            'totalReferral' => $totalReferral,
            'topReferralName' => $realTopReferral ? $realTopReferral->nama_referensi : '-'
        ])->layout('layouts.admin');
    }

    public function export()
    {
        $fileName = 'Laporan_Referral_PMB_' . date('d-m-Y') . '.xlsx';
        $context = app(\App\Services\AcademicYearContext::class);

        return Excel::download(
            new ReferralExport($this->search, $this->filterSumber, $this->rewardPerSiswa, $context->current()),
            $fileName
        );
    }

    public function exportDetail($nama, $hp = null)
    {
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '_', $nama);
        $fileName = 'Detail_Rekrut_' . $safeName . '.xlsx';
        $context = app(\App\Services\AcademicYearContext::class);

        return Excel::download(
            new ReferralDetailExport($nama, $hp, $context->current()),
            $fileName
        );
    }

    // --- UPDATED: PENCARIAN DETAIL PRIORITAS NO HP ---
    public function showDetails($nama, $hp = null)
    {
        $this->detailReferrerName = $nama;
        $this->detailReferrerHp = $hp;

        $query = app(\App\Services\AcademicYearContext::class)->apply(Pendaftar::with('user'));

        // LOGIKA BARU: 
        // 1. Jika ada Nomor HP, gunakan itu sebagai kunci pencarian utama (lebih akurat untuk Dosen/Staf).
        // 2. Jika tidak ada HP, baru gunakan Nama sebagai kunci, tapi pastikan kolom HP di DB juga kosong 
        //    agar tidak tertukar dengan orang lain yang punya nama sama tapi punya HP.
        
        if (!empty($hp)) {
            $query->where('nomor_hp_referensi', $hp);
        } else {
            $query->where('nama_referensi', $nama)
                  ->where(function($q) {
                      $q->whereNull('nomor_hp_referensi')
                        ->orWhere('nomor_hp_referensi', '');
                  });
        }

        $this->detailList = $query->orderBy('created_at', 'desc')->get();
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->detailList = [];
        $this->detailReferrerHp = '';
    }
}