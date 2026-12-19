<?php

namespace App\Livewire\Camaba;

use App\Livewire\Concerns\ThrottlesActions;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use RuntimeException;

#[Layout('layouts.camaba')]
class Payment extends CamabaComponent
{
    use ThrottlesActions;
    use WithFileUploads;

    public ?int $payment_method_id = null;

    public string $paid_at = '';

    public $proof = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        parent::mount();

        // Only pre-select a method that is still an active transfer account;
        // a historical cash/inactive method must never become the submitted
        // default when the applicant uploads a new transfer proof.
        $currentMethodId = $this->application?->payment?->payment_method_id;

        $this->payment_method_id = ($currentMethodId
            ? PaymentMethod::transfer()->whereKey($currentMethodId)->value('id')
            : null)
            ?? PaymentMethod::transfer()->value('id');
        $this->paid_at = $this->application?->payment?->paid_at?->format('Y-m-d') ?? now()->format('Y-m-d');
    }

    public function uploadProof(PaymentService $service): void
    {
        if (! $this->application) {
            return;
        }

        if ($this->application->isFinal()) {
            $this->addError('proof', 'Pendaftaran sudah final. Bukti pembayaran tidak dapat diunggah lagi.');

            return;
        }

        if (! $this->application->payment) {
            $this->addError('proof', 'Tagihan belum tersedia. Selesaikan pilihan jalur dan program studi terlebih dahulu.');

            return;
        }

        $this->statusMessage = null;

        $this->throttleAction('payment-upload', 'proof', 10, 300, 'Terlalu banyak unggahan bukti pembayaran. Tunggu beberapa menit lalu coba lagi.');

        $validated = $this->validate([
            'payment_method_id' => [
                'required',
                Rule::exists('payment_methods', 'id')
                    ->where(fn ($query) => $query->where('is_active', true)->where('is_cash', false)),
            ],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'payment_method_id.required' => 'Pilih rekening tujuan transfer.',
            'payment_method_id.exists' => 'Rekening tujuan transfer tidak aktif atau tidak tersedia. Pilih rekening transfer yang aktif.',
            'paid_at.before_or_equal' => 'Tanggal transfer tidak boleh melebihi hari ini.',
            'proof.required' => 'Unggah bukti transfer.',
            'proof.mimes' => 'Bukti transfer harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);

        try {
            $service->uploadProof($this->application, $validated, $this->proof);
            $this->reset('proof');
            $this->statusMessage = 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi panitia.';
            $this->refreshApplication();
        } catch (RuntimeException $exception) {
            $this->addError('proof', $exception->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.camaba.payment', [
            'methods' => PaymentMethod::transfer()->get(),
            'cashMethod' => PaymentMethod::cash()->first(),
        ]);
    }
}
