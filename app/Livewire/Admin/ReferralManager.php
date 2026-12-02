<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ReferralReward;
use App\Models\ReferralScheme;
use App\Models\Pendaftar;
use App\Services\Logger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ReferralManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    // Filter Properties
    public $search = '';
    public $filterStatus = '';
    public $perPage = 15;

    // Form Properties
    public $rewardId;
    public $pendaftar_id;
    public $nama_referensi; // Properti baru
    public $nomor_hp_referensi; // Properti baru
    public $referral_scheme_id;
    public $reward_amount;
    public $status = 'eligible';

    // UI States
    public $showModal = false;
    public $isEdit = false;

    protected function rules()
    {
        return [
            'pendaftar_id' => 'required|exists:pendaftars,id',
            'nama_referensi' => 'required|string|max:255',
            'nomor_hp_referensi' => 'nullable|string|max:20',
            'referral_scheme_id' => 'required|exists:referral_schemes,id',
            'reward_amount' => 'required|numeric|min:0',
            'status' => 'required|in:eligible,paid,cancelled',
        ];
    }

    public function mount()
    {
        if (!Auth::check() || !in_array(Auth::user()->role, ['admin', 'keuangan', 'akademik'])) {
            abort(403);
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
    }

    // Auto-fill nama dan no HP referensi ketika pendaftar dipilih di dropdown
    public function updatedPendaftarId($id)
    {
        if ($id) {
            $pendaftar = app(\App\Services\AcademicYearContext::class)
                ->apply(Pendaftar::query())
                ->find($id);

            if (!$pendaftar) {
                $this->pendaftar_id = null;
                $this->nama_referensi = null;
                $this->nomor_hp_referensi = null;
                return;
            }

            $this->nama_referensi = $pendaftar->nama_referensi;
            $this->nomor_hp_referensi = $pendaftar->nomor_hp_referensi;
        } else {
            $this->nama_referensi = null;
            $this->nomor_hp_referensi = null;
        }
    }

    public function render()
    {
        $context = app(\App\Services\AcademicYearContext::class);

        $rewards = ReferralReward::query()
            ->with(['pendaftar.user', 'scheme'])
            ->whereHas('pendaftar', function ($q) use ($context) {
                $context->apply($q);
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereHas('pendaftar.user', function ($user) {
                        $user->where('name', 'like', "%{$this->search}%");
                    })->orWhereHas('pendaftar', function ($pendaftar) {
                        $pendaftar->where('nama_referensi', 'like', "%{$this->search}%");
                    });
                });
            })
            ->when($this->filterStatus, function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->latest()
            ->paginate($this->perPage);

        $pendaftars = [];
        $schemes = [];

        if ($this->showModal) {
            $pendaftars = $context->apply(Pendaftar::query())
                ->join('users', 'pendaftars.user_id', '=', 'users.id')
                ->orderBy('users.name')
                ->select('pendaftars.id', 'users.name')
                ->get();

            $schemes = ReferralScheme::orderBy('name')->get();
        }

        return view('livewire.admin.referral-manager', [
            'rewards' => $rewards,
            'pendaftars' => $pendaftars,
            'schemes' => $schemes,
        ])->layout('layouts.admin');
    }

    public function resetForm()
    {
        $this->reset(['rewardId', 'pendaftar_id', 'nama_referensi', 'nomor_hp_referensi', 'referral_scheme_id', 'reward_amount', 'status']);
        $this->status = 'eligible';
        $this->resetValidation();
    }

    public function create()
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->showModal = true;
    }

    public function edit($id)
    {
        $reward = ReferralReward::with('pendaftar')->findOrFail($id);

        $this->rewardId = $reward->id;
        $this->pendaftar_id = $reward->pendaftar_id;
        $this->referral_scheme_id = $reward->referral_scheme_id;
        $this->reward_amount = $reward->reward_amount;
        $this->status = $reward->status;

        // Isi referensi dari data pendaftar terkait
        if ($reward->pendaftar) {
            $this->nama_referensi = $reward->pendaftar->nama_referensi;
            $this->nomor_hp_referensi = $reward->pendaftar->nomor_hp_referensi;
        }

        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        DB::transaction(function () {
            $action = $this->rewardId ? 'UPDATE' : 'CREATE';
            $actor = Auth::user()->name;

            // 1. Update/Ganti Orang Referensinya di tabel Pendaftars
            $pendaftar = app(\App\Services\AcademicYearContext::class)
                ->apply(Pendaftar::query())
                ->findOrFail($this->pendaftar_id);
            $pendaftar->update([
                'nama_referensi' => $this->nama_referensi,
                'nomor_hp_referensi' => $this->nomor_hp_referensi,
            ]);

            // 2. Simpan Reward
            $reward = ReferralReward::updateOrCreate(
                ['id' => $this->rewardId],
                [
                    'pendaftar_id' => $this->pendaftar_id,
                    'referral_scheme_id' => $this->referral_scheme_id,
                    'reward_amount' => $this->reward_amount,
                    'status' => $this->status,
                    'paid_at' => $this->status === 'paid' ? now() : null,
                    'processed_by' => Auth::id(),
                ]
            );

            // LOGGING DENGAN NAMA USER
            Logger::record($action, 'Manajemen Reward', "User ($actor) menyimpan Reward #{$reward->id} untuk Pendaftar #{$this->pendaftar_id} dengan status: {$this->status}. Referensi diubah ke: {$this->nama_referensi}");
        });

        $this->showModal = false;
        session()->flash('success', 'Data Reward dan Informasi Referensi berhasil disimpan.');
    }

    public function markAsPaid($id)
    {
        DB::transaction(function () use ($id) {
            $reward = ReferralReward::findOrFail($id);
            $oldStatus = $reward->status;
            $actor = Auth::user()->name;

            $reward->update([
                'status' => 'paid',
                'paid_at' => now(),
                'processed_by' => Auth::id(),
            ]);

            // LOGGING DENGAN NAMA USER
            Logger::record('UPDATE', 'Pembayaran Reward', "User ($actor) menandai Reward #{$id} sebagai PAID (Status lama: $oldStatus)");
        });

        session()->flash('success', 'Status berhasil diubah menjadi PAID.');
    }

    public function delete($id)
    {
        DB::transaction(function () use ($id) {
            $reward = ReferralReward::findOrFail($id);
            $actor = Auth::user()->name;

            // LOGGING DENGAN NAMA USER
            Logger::record('DELETE', 'Hapus Reward', "User ($actor) menghapus Reward #{$id} milik pendaftar #{$reward->pendaftar_id}");

            $reward->delete();
        });

        session()->flash('success', 'Data Reward berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->showModal = false;
    }
}