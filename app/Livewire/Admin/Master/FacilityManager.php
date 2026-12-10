<?php

namespace App\Livewire\Admin\Master;

use App\Models\Facility;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin', ['title' => 'Fasilitas Kampus', 'section' => 'Master PMB'])]
class FacilityManager extends Component
{
    use WithFileUploads;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public $photo;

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

        $facility = Facility::findOrFail($id);
        $this->editingId = $facility->id;
        $this->form = [
            'name' => $facility->name,
            'description' => $facility->description,
            'image_path' => $facility->image_path,
            'sort_order' => $facility->sort_order,
            'is_active' => (bool) $facility->is_active,
        ];
        $this->photo = null;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:255', Rule::unique('facilities', 'name')->ignore($this->editingId)],
            'form.description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'form.is_active' => ['boolean'],
        ], [
            'form.name.unique' => 'Nama fasilitas sudah terdaftar.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $payload = [
            'name' => trim($validated['form']['name']),
            'description' => ($validated['form']['description'] ?? '') !== '' ? $validated['form']['description'] : null,
            'sort_order' => (int) ($validated['form']['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['form']['is_active'] ?? false),
        ];

        $oldImagePath = $this->editingId
            ? Facility::query()->whereKey($this->editingId)->value('image_path')
            : null;

        if ($this->photo) {
            $payload['image_path'] = $this->photo->store('facilities', 'public');
        }

        $facility = Facility::updateOrCreate(['id' => $this->editingId], $payload);

        if ($this->photo && $oldImagePath && $oldImagePath !== $facility->image_path) {
            $this->deleteStoredPhoto($oldImagePath);
        }

        session()->flash('status', $this->editingId ? 'Fasilitas berhasil diperbarui.' : 'Fasilitas berhasil ditambahkan.');
        $this->closeForm();
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $facility = Facility::findOrFail($id);
        $facility->forceFill(['is_active' => ! $facility->is_active])->save();

        session()->flash('status', 'Status fasilitas '.$facility->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $facility = Facility::findOrFail($id);
        $this->deleteStoredPhoto($facility->image_path);
        $facility->delete();

        session()->flash('status', 'Fasilitas berhasil dihapus.');
    }

    /**
     * Hapus hanya berkas unggahan admin di disk public. Foto bawaan
     * seeder (folder images/ pada public) adalah aset repo dan tidak
     * boleh ikut terhapus saat fasilitas dihapus/diganti fotonya.
     */
    private function deleteStoredPhoto(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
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
            'name' => '',
            'description' => '',
            'image_path' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->photo = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.master.facility-manager', [
            'facilities' => Facility::query()
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
