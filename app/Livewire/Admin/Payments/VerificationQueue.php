<?php

namespace App\Livewire\Admin\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Verifikasi Pembayaran', 'section' => 'Verifikasi Pembayaran'])]
class VerificationQueue extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = 'pending';

    public ?int $reviewingId = null;

    public string $decision = PaymentStatus::Verified->value;

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('payments.verify');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function openReview(int $paymentId, string $decision): void
    {
        $payment = Payment::query()->with('application.user')->findOrFail($paymentId);

        Gate::authorize('verify', $payment);

        $this->reviewingId = $payment->id;
        $this->decision = $decision;
        $this->notes = '';
        $this->resetErrorBag();
    }

    public function closeReview(): void
    {
        $this->reset('reviewingId', 'notes');
        $this->resetErrorBag();
    }

    public function confirmReview(PaymentService $service): void
    {
        $payment = Payment::query()->with('application')->findOrFail($this->reviewingId);

        Gate::authorize('verify', $payment);

        if ($this->decision === PaymentStatus::Rejected->value) {
            $this->validate([
                'notes' => ['required', 'string', 'max:500'],
            ], [
                'notes.required' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        try {
            if ($this->decision === PaymentStatus::Verified->value) {
                $service->verify($payment, auth()->user(), $this->notes ?: null);
                session()->flash('status', 'Pembayaran '.$payment->invoice_number.' berhasil diverifikasi.');
            } else {
                $service->reject($payment, auth()->user(), $this->notes);
                session()->flash('status', 'Pembayaran '.$payment->invoice_number.' ditolak dan pendaftar diminta mengunggah ulang.');
            }
        } catch (RuntimeException $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->closeReview();
    }

    public function render()
    {
        $payments = Payment::query()
            ->whereHas('application', fn ($query) => $query->visibleTo(auth()->user()))
            ->with(['application.user', 'application.firstChoice', 'method', 'verifier'])
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->where(function ($payment) use ($term) {
                    $payment->whereRaw('LOWER(invoice_number) LIKE ?', [$term])
                        ->orWhereHas('application', function ($application) use ($term) {
                            $application->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                                ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
                        });
                });
            })
            ->latest('updated_at')
            ->paginate(12);

        return view('livewire.admin.payments.verification-queue', [
            'payments' => $payments,
            'statuses' => PaymentStatus::options(),
            'reviewing' => $this->reviewingId ? Payment::with(['application.user', 'method'])->find($this->reviewingId) : null,
        ]);
    }
}
