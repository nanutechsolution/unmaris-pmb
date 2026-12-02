<?php

namespace App\Exports;

use App\Models\Pendaftar;
use App\Services\AcademicYearContext;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PendaftarExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * Academic-year context for the export.
     *
     * null / AcademicYearContext::ALL  -> all registrations
     * AcademicYearContext::UNMAPPED    -> legacy registrations without a year
     * a year label (e.g. "2026/2027")  -> only that academic year
     */
    public function __construct(private ?string $tahunAkademik = null)
    {
    }

    public function collection()
    {
        $query = Pendaftar::with('user');

        if ($this->tahunAkademik === AcademicYearContext::UNMAPPED) {
            $query->tanpaTahunAkademik();
        } elseif ($this->tahunAkademik && $this->tahunAkademik !== AcademicYearContext::ALL) {
            $query->forTahunAkademik($this->tahunAkademik);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'No. Pendaftaran',
            'Nama Lengkap',
            'Email',
            'Nomor HP',
            'Jalur',
            'NISN',
            'Asal Sekolah',
            'Pilihan Prodi 1',
            'Pilihan Prodi 2',
            'Status',
            'Tanggal Daftar',
        ];
    }

    public function map($pendaftar): array
    {
        return [
            'REG-' . str_pad($pendaftar->id, 5, '0', STR_PAD_LEFT),
            $pendaftar->user->name,
            $pendaftar->user->email,
            $pendaftar->user->nomor_hp,
            ucfirst($pendaftar->jalur_pendaftaran),
            $pendaftar->nisn ?? '-',
            $pendaftar->asal_sekolah,
            $pendaftar->pilihan_prodi_1,
            $pendaftar->pilihan_prodi_2 ?? '-',
            strtoupper($pendaftar->status_pendaftaran),
            $pendaftar->created_at->format('d-m-Y H:i'),
        ];
    }
}