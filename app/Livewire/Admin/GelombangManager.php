<?php

namespace App\Livewire\Admin;

use App\Models\Gelombang;
use Livewire\Component;

class GelombangManager extends Component
{
    // Form Variables
    public $nama_gelombang;

    public $tahun_akademik;

    public $tgl_mulai;

    public $tgl_selesai;

    // Inline academic year editor for existing (legacy) periods
    public $tahunAkademikPerGelombang = [];

    // Filters (server-side, never CSS-only)
    public $filterTahunAkademik = '';

    public $filterStatus = '';

    public $search = '';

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

    /**
     * Full history + filters. Historical rows are never removed here.
     */
    public function getGelombangsProperty()
    {
        $search = trim((string) $this->search);

        return Gelombang::query()
            ->when(
                $this->filterTahunAkademik !== '',
                fn ($query) => $query->where('tahun_akademik', $this->filterTahunAkademik)
            )
            ->when(
                $this->filterStatus !== '',
                fn ($query) => $query->status($this->filterStatus)
            )
            ->when(
                $search !== '',
                fn ($query) => $query->where('nama_gelombang', 'like', '%'.$search.'%')
            )
            ->orderByDesc('tgl_mulai')
            ->get();
    }

    public function resetFilters(): void
    {
        $this->filterTahunAkademik = '';
        $this->filterStatus = '';
        $this->search = '';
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
            'is_active' => false, // Default: belum dibuka
        ]);

        $this->reset(['nama_gelombang', 'tahun_akademik', 'tgl_mulai', 'tgl_selesai']);
        $this->refreshTahunAkademikInputs();
        session()->flash('message', 'Gelombang baru berhasil ditambahkan.');
    }

    /**
     * Manual open/close switch for a single period.
     *
     * Other periods are intentionally left untouched so the administrator can
     * prepare next year's schedule without closing the running registration.
     * The public status is still date-driven (a future period can never be
     * "open" before its start date).
     */
    public function toggleActive($id)
    {
        $gelombang = Gelombang::find($id);

        if (! $gelombang) {
            return;
        }

        $gelombang->update(['is_active' => ! $gelombang->is_active]);

        session()->flash(
            'message',
            $gelombang->is_active
                ? 'Gelombang dibuka. Pendaftaran mengikuti tanggal periode.'
                : 'Gelombang ditutup secara manual.'
        );
    }

    public function delete($id)
    {
        $gelombang = Gelombang::find($id);

        if (! $gelombang) {
            return;
        }

        // Safety: never orphan applicant period links through deletion.
        if ($gelombang->pendaftars()->exists()) {
            session()->flash('error', 'Gelombang tidak dapat dihapus karena sudah memiliki pendaftar. Nonaktifkan saja.');

            return;
        }

        $gelombang->delete();
    }

    public function render()
    {
        return view('livewire.admin.gelombang-manager', [
            'gelombangs' => $this->gelombangs,
            'tahunAkademikOptions' => Gelombang::tahunAkademikList(),
            'statusOptions' => Gelombang::statusOptions(),
        ]);
    }
}
