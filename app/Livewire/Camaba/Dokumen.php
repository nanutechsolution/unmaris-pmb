<?php

namespace App\Livewire\Camaba;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.camaba')]
class Dokumen extends Component
{
    /**
     * Definisi dokumen: label, kolom path, dan apakah wajib.
     */
    protected function definitions($pendaftar): array
    {
        return [
            'foto' => [
                'label' => 'Pas Foto',
                'path' => $pendaftar->foto_path,
                'keterangan' => 'Latar belakang biru, wajah terlihat jelas.',
                'wajib' => true,
            ],
            'ktp' => [
                'label' => 'KTP / Kartu Keluarga',
                'path' => $pendaftar->ktp_path,
                'keterangan' => 'Pindai KTP atau Kartu Keluarga.',
                'wajib' => true,
            ],
            'akta' => [
                'label' => 'Akta Kelahiran',
                'path' => $pendaftar->akta_path,
                'keterangan' => 'Boleh dikosongkan jika tidak tersedia.',
                'wajib' => false,
            ],
            'ijazah' => [
                'label' => 'Ijazah / SKL',
                'path' => $pendaftar->ijazah_path,
                'keterangan' => 'Ijazah asli atau Surat Keterangan Lulus.',
                'wajib' => true,
            ],
            'transkrip' => [
                'label' => 'Transkrip Nilai',
                'path' => $pendaftar->transkrip_path,
                'keterangan' => 'Halaman nilai di belakang ijazah.',
                'wajib' => true,
            ],
            'beasiswa' => [
                'label' => 'Dokumen Beasiswa',
                'path' => $pendaftar->file_beasiswa,
                'keterangan' => 'Gabungan KIP/SKTM/rapor untuk jalur beasiswa.',
                'wajib' => $pendaftar->jalur_pendaftaran === 'beasiswa',
            ],
        ];
    }

    /**
     * Ubah entri doc_status menjadi status tampilan yang konsisten.
     *
     * Catatan: admin menulis 'approved' pada beberapa alur lama, sedangkan
     * konfigurasi memakai 'verified'. Keduanya diperlakukan sama (Valid).
     */
    protected function resolveStatus(?array $entry, bool $hasFile): array
    {
        $raw = $entry['status'] ?? null;
        $reason = $entry['reason'] ?? null;
        $labels = config('pmb.document_statuses', []);

        if ($raw === 'rejected') {
            return [
                'key' => 'rejected',
                'label' => $labels['rejected'] ?? 'Ditolak',
                'tone' => 'rejected',
                'locked' => false,
                'reason' => $reason,
            ];
        }

        if (in_array($raw, ['approved', 'verified'], true)) {
            return [
                'key' => 'verified',
                'label' => $labels['verified'] ?? 'Valid',
                'tone' => 'valid',
                'locked' => true,
                'reason' => $reason,
            ];
        }

        if ($hasFile) {
            return [
                'key' => 'waiting',
                'label' => $labels['waiting'] ?? 'Menunggu Verifikasi',
                'tone' => 'pending',
                'locked' => false,
                'reason' => null,
            ];
        }

        return [
            'key' => 'pending',
            'label' => $labels['pending'] ?? 'Belum Upload',
            'tone' => 'neutral',
            'locked' => false,
            'reason' => null,
        ];
    }

    public function mount()
    {
        if (! Auth::user()->pendaftar) {
            return redirect()->route('camaba.formulir');
        }
    }

    public function render()
    {
        $pendaftar = Auth::user()->pendaftar;
        $docStatus = $pendaftar->doc_status ?? [];

        // Camaba hanya boleh mengganti dokumen selama formulir masih
        // dapat diperbaiki (draf/perbaikan) dan dokumen belum Valid.
        $bisaUbah = in_array($pendaftar->status_pendaftaran, ['draft', 'perbaikan'], true);

        $documents = [];

        foreach ($this->definitions($pendaftar) as $key => $definition) {
            if ($key === 'beasiswa' && ! $definition['wajib'] && empty($definition['path'])) {
                continue;
            }

            $status = $this->resolveStatus($docStatus[$key] ?? null, ! empty($definition['path']));

            $documents[] = [
                'key' => $key,
                'label' => $definition['label'],
                'keterangan' => $definition['keterangan'],
                'wajib' => $definition['wajib'],
                'path' => $definition['path'],
                'url' => $definition['path'] ? asset('storage/' . ltrim($definition['path'], '/')) : null,
                'status' => $status['key'],
                'status_label' => $status['label'],
                'tone' => $status['tone'],
                'locked' => $status['locked'],
                'reason' => $status['reason'],
                'bisa_ubah' => $bisaUbah && ! $status['locked'],
            ];
        }

        $ringkasan = [
            'total' => count($documents),
            'valid' => count(array_filter($documents, fn ($doc) => $doc['status'] === 'verified')),
            'menunggu' => count(array_filter($documents, fn ($doc) => $doc['status'] === 'waiting')),
            'perlu_aksi' => count(array_filter(
                $documents,
                fn ($doc) => in_array($doc['status'], ['pending', 'rejected'], true) && $doc['wajib']
            )),
        ];

        return view('camaba.documents', compact('pendaftar', 'documents', 'ringkasan'));
    }
}
