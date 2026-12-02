<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Pendaftar;
use App\Services\AcademicYearContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;

class Dashboard extends Component
{
    // Menggunakan Layout Admin yang sudah kita buat sebelumnya
    #[Layout('layouts.admin')]
    public function render()
    {
        $context = app(AcademicYearContext::class);

        // 1. Statistik Utama (KPI Cards) - scoped to the selected academic year
        $totalPendaftar = $context->apply(Pendaftar::query())->count();
        $menungguVerifikasi = $context->apply(Pendaftar::query())
            ->where('status_pendaftaran', 'submit')->count();
        $sudahLulus = $context->apply(Pendaftar::query())
            ->where('status_pendaftaran', 'lulus')->count();

        // 2. Statistik Per Prodi
        $statsProdi = $context->apply(Pendaftar::query())
            ->select('pilihan_prodi_1', DB::raw('count(*) as total'))
            ->groupBy('pilihan_prodi_1')
            ->orderByDesc('total')
            ->get();

        // 3. Pendaftar Terbaru (5 orang)
        $terbaru = $context->apply(Pendaftar::with('user'))->latest()->take(5)->get();

        return view('livewire.admin.dashboard', compact(
            'totalPendaftar',
            'menungguVerifikasi',
            'sudahLulus',
            'statsProdi',
            'terbaru'
        ));
    }
}
