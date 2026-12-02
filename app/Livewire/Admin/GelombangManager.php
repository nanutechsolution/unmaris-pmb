<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Gelombang;

class GelombangManager extends Component
{
    // Form Variables
    public $nama_gelombang, $tahun_akademik, $tgl_mulai, $tgl_selesai;

    // Inline academic year editor for existing (legacy) periods
    public $tahunAkademikPerGelombang = [];

    public function mount()
    {
        $this->refreshTahunAkademikInputs();
    }

    private function refreshTahunAkademikInputs(): void
    {
        $this->tahunAkademikPerGelombang = Gelombang::query()
            ->pluck('tahun_akademik', 'id')
            ->map(fn ($value) => $value ?? '')
            ->toArray();
    }

    public function saveTahunAkademik(int $id): void
    {
        $value = (string) ($this->tahunAkademikPerGelombang[$id] ?? '');

        $validator = validator(
            ['tahun_akademik' => $value],
            ['tahun_akademik' => 'required|string|max:20|regex:/^[0-9]{4}\/[0-9]{4}$/'],
            ['tahun_akademik.regex' => 'Format tahun akademik harus YYYY/YYYY, contoh 2026/2027.']
        );

        if ($validator->fails()) {
            $this->addError("tahunAkademikPerGelombang.$id", $validator->errors()->first('tahun_akademik'));
            return;
        }

        Gelombang::whereKey($id)->update(['tahun_akademik' => $value]);
        $this->resetErrorBag("tahunAkademikPerGelombang.$id");
        $this->refreshTahunAkademikInputs();
        session()->flash('message', 'Tahun akademik gelombang diperbarui.');
    }

    public function render()
    {
        return view('livewire.admin.gelombang-manager', [
            'gelombangs' => Gelombang::orderBy('tgl_mulai', 'asc')->get()
        ]);
    }

    public function store()
    {
        $this->validate([
            'nama_gelombang' => 'required|string|max:255',
            'tahun_akademik' => 'required|string|max:20|regex:/^[0-9]{4}\/[0-9]{4}$/',
            'tgl_mulai' => 'required|date',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
        ], [
            'tahun_akademik.regex' => 'Format tahun akademik harus YYYY/YYYY, contoh 2026/2027.',
        ]);

        Gelombang::create([
            'nama_gelombang' => $this->nama_gelombang,
            'tahun_akademik' => $this->tahun_akademik,
            'tgl_mulai' => $this->tgl_mulai,
            'tgl_selesai' => $this->tgl_selesai,
            'is_active' => false // Default mati
        ]);

        $this->reset(['nama_gelombang', 'tahun_akademik', 'tgl_mulai', 'tgl_selesai']);
        $this->refreshTahunAkademikInputs();
        session()->flash('message', 'Gelombang baru berhasil ditambahkan.');
    }

    public function toggleActive($id)
    {
        $gelombang = Gelombang::find($id);
        
        if ($gelombang->is_active) {
            // Jika mau dimatikan, matikan saja
            $gelombang->update(['is_active' => false]);
        } else {
            // Jika mau dihidupkan, matikan YANG LAIN dulu (Hanya 1 aktif)
            Gelombang::where('id', '!=', $id)->update(['is_active' => false]);
            $gelombang->update(['is_active' => true]);
        }
    }

    public function delete($id)
    {
        $gelombang = Gelombang::find($id);

        if (!$gelombang) {
            return;
        }

        // Safety: never orphan applicant period links through deletion.
        if ($gelombang->pendaftars()->exists()) {
            session()->flash('error', 'Gelombang tidak dapat dihapus karena sudah memiliki pendaftar. Nonaktifkan saja.');
            return;
        }

        $gelombang->delete();
    }
}