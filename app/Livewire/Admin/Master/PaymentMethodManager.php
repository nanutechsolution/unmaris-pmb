<?php

namespace App\Livewire\Admin\Master;

use App\Models\PaymentMethod;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Rekening Pembayaran', 'section' => 'Master PMB'])]
class PaymentMethodManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('master.manage');
        $this->resetForm();
    }

    public function create(): void
    {
        Gate::authorize('master.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('master.manage');

        $method = PaymentMethod::findOrFail($id);
        $this->editingId = $method->id;
        $this->form = [
            'code' => $method->code,
            'name' => $method->name,
            'account_number' => $method->account_number,
            'account_holder' => $method->account_holder,
            'instructions' => $method->instructions,
            'sort_order' => $method->sort_order,
            'is_active' => (bool) $method->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $editing = $this->editingId ? PaymentMethod::find($this->editingId) : null;

        $rules = [
            'form.code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('payment_methods', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.instructions' => ['nullable', 'string', 'max:1000'],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'form.is_active' => ['boolean'],
        ];

        // Cash is officer-recorded and has no bank account fields in the form.
        if (! $editing?->is_cash) {
            $rules['form.account_number'] = ['required', 'string', 'max:50'];
            $rules['form.account_holder'] = ['required', 'string', 'max:255'];
        }

        $validated = $this->validate($rules);

        $payload = $validated['form'];
        $payload['code'] = $editing?->is_cash
            ? $editing->code
            : strtoupper(trim($payload['code']));
        $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);

        if ($editing?->is_cash) {
            // Keep the existing row's account placeholders untouched.
            $payload['account_number'] = $editing->account_number;
            $payload['account_holder'] = $editing->account_holder;
        }

        PaymentMethod::updateOrCreate(['id' => $this->editingId], $payload);

        session()->flash('status', $editing?->is_cash
            ? 'Metode pembayaran tunai berhasil diperbarui.'
            : ($this->editingId ? 'Rekening pembayaran berhasil diperbarui.' : 'Rekening pembayaran berhasil ditambahkan.'));

        $this->closeForm();
    }

    public ?int $confirmingToggleId = null;

    public string $confirmingName = '';

    public bool $confirmingActive = false;

    public bool $confirmingIsCash = false;

    public function openConfirmToggle(int $id): void
    {
        $method = PaymentMethod::query()->findOrFail($id);

        $this->confirmingToggleId = $method->id;
        $this->confirmingName = $method->name.($method->account_number && $method->account_number !== '-' ? ' · '.$method->account_number : '');
        $this->confirmingActive = (bool) $method->is_active;
        $this->confirmingIsCash = (bool) $method->is_cash;
        $this->resetErrorBag('action');
    }

    public function closeConfirm(): void
    {
        $this->confirmingToggleId = null;
        $this->confirmingIsCash = false;
        $this->resetErrorBag('action');
    }

    public function confirmToggle(): void
    {
        if (! $this->confirmingToggleId) {
            return;
        }

        try {
            $this->toggle($this->confirmingToggleId);
        } catch (AuthorizationException) {
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah rekening ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $method = PaymentMethod::findOrFail($id);
        $method->forceFill(['is_active' => ! $method->is_active])->save();

        session()->flash('status', 'Status rekening '.$method->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $method = PaymentMethod::findOrFail($id);

        if ($method->is_cash) {
            $this->addError('delete', 'Metode pembayaran tunai adalah konfigurasi sistem dan tidak dapat dihapus. Nonaktifkan saja.');

            return;
        }

        if ($method->payments()->exists()
            || \App\Models\PaymentSubmission::query()->where('payment_method_id', $method->id)->exists()
            || \App\Models\CommissionPayout::query()->where('payment_method_id', $method->id)->exists()) {
            $this->addError('delete', 'Rekening sudah dipakai pada pembayaran atau riwayat transaksi. Nonaktifkan saja.');

            return;
        }

        $method->delete();
        session()->flash('status', 'Rekening pembayaran berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'code' => '',
            'name' => '',
            'account_number' => '',
            'account_holder' => '',
            'instructions' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.master.payment-method-manager', [
            'methods' => PaymentMethod::query()->orderBy('sort_order')->get(),
        ]);
    }
}
