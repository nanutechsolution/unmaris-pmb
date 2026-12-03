<?php

namespace App\Livewire\Admin;

use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Services\Logger;
use Livewire\Component;
use Livewire\WithPagination;

class AcademicYearMapper extends Component
{
    use WithPagination;

    public $search = '';

    public $targetGelombangId = '';

    public $selected = [];

    public $selectAll = false;

    protected $messages = [
        'targetGelombangId.required' => 'Pilih gelombang tujuan terlebih dahulu.',
        'targetGelombangId.exists' => 'Gelombang tujuan tidak ditemukan.',
        'selected.required' => 'Pilih minimal satu data yang akan dipetakan.',
        'selected.min' => 'Pilih minimal satu data yang akan dipetakan.',
    ];

    public function mount()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function updatingSearch()
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value)
    {
        $this->selected = $value
            ? $this->query()->pluck('id')->map(fn ($id) => (string) $id)->all()
            : [];
    }

    /**
     * Pendaftar yang belum punya gelombang (belum terpetakan).
     */
    protected function query()
    {
        $search = trim((string) $this->search);

        return Pendaftar::query()
            ->whereNull('gelombang_id')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';

                $q->where(function ($sub) use ($like) {
                    $sub->where('nisn', 'like', $like)
                        ->orWhere('nomor_hp', 'like', $like)
                        ->orWhereHas('user', function ($user) use ($like) {
                            $user->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                });
            });
    }

    public function mapSelected()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $this->validate([
            'targetGelombangId' => 'required|exists:gelombangs,id',
            'selected' => 'required|array|min:1',
        ]);

        $ids = Pendaftar::whereNull('gelombang_id')
            ->whereIn('id', $this->selected)
            ->pluck('id');

        $this->assignToTarget($ids);
    }

    /**
     * Petakan semua data yang cocok dengan pencarian saat ini.
     */
    public function mapAll()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $this->validate([
            'targetGelombangId' => 'required|exists:gelombangs,id',
        ]);

        $this->assignToTarget($this->query()->pluck('id'));
    }

    protected function assignToTarget($ids): void
    {
        $gelombang = Gelombang::find($this->targetGelombangId);

        if (! $gelombang) {
            $this->addError('targetGelombangId', 'Gelombang tujuan tidak ditemukan.');

            return;
        }

        if (blank($gelombang->tahun_akademik)) {
            $this->addError(
                'targetGelombangId',
                'Gelombang tujuan belum memiliki tahun akademik. Isi dulu di menu Gelombang.'
            );

            return;
        }

        if ($ids->isEmpty()) {
            $this->addError('selected', 'Tidak ada data belum terpetakan yang cocok untuk dipetakan.');

            return;
        }

        $count = Pendaftar::whereIn('id', $ids)->update(['gelombang_id' => $gelombang->id]);

        Logger::record(
            'UPDATE',
            'Pemetaan Tahun Akademik',
            "Memetakan {$count} pendaftar ke {$gelombang->nama_gelombang} ({$gelombang->tahun_akademik})"
        );

        $this->selected = [];
        $this->selectAll = false;

        session()->flash(
            'message',
            "{$count} data berhasil dipetakan ke {$gelombang->nama_gelombang} ({$gelombang->tahun_akademik})."
        );
    }

    public function render()
    {
        return view('livewire.admin.academic-year-mapper', [
            'pendaftars' => $this->query()->with('user')->latest()->paginate(20),
            'totalUnmapped' => Pendaftar::whereNull('gelombang_id')->count(),
            'gelombangs' => Gelombang::query()
                ->whereNotNull('tahun_akademik')
                ->where('tahun_akademik', '!=', '')
                ->orderByDesc('tgl_mulai')
                ->get(),
            'gelombangTanpaTahun' => Gelombang::query()
                ->where(function ($q) {
                    $q->whereNull('tahun_akademik')->orWhere('tahun_akademik', '');
                })
                ->count(),
        ])->layout('layouts.admin');
    }
}
