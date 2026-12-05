<?php

namespace App\Livewire\Admin\Documents;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequirement;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Verifikasi Dokumen', 'section' => 'Verifikasi Dokumen'])]
class VerificationQueue extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = 'pending';

    #[Url(history: true)]
    public string $requirement = '';

    public ?int $reviewingId = null;

    public string $decision = DocumentStatus::Approved->value;

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('documents.verify');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'requirement'], true)) {
            $this->resetPage();
        }
    }

    public function openReview(int $documentId, string $decision): void
    {
        $document = ApplicationDocument::query()->with('requirement', 'application')->findOrFail($documentId);

        Gate::authorize('verify', $document);

        if ($document->status === DocumentStatus::Draft
            || $document->application?->status === ApplicationStatus::Draft) {
            $this->addError('review', 'Dokumen ini belum diajukan oleh pendaftar.');

            return;
        }

        $this->reviewingId = $document->id;
        $this->decision = $decision;
        $this->notes = '';
        $this->resetErrorBag();
    }

    public function closeReview(): void
    {
        $this->reset('reviewingId', 'notes');
        $this->resetErrorBag();
    }

    public function confirmReview(DocumentService $service): void
    {
        $document = ApplicationDocument::query()->findOrFail($this->reviewingId);

        Gate::authorize('verify', $document);

        if ($this->decision === DocumentStatus::Rejected->value) {
            $this->validate([
                'notes' => ['required', 'string', 'max:500'],
            ], [
                'notes.required' => 'Catatan alasan penolakan wajib diisi.',
            ]);
        }

        try {
            if ($this->decision === DocumentStatus::Approved->value) {
                $service->approve($document, auth()->user(), $this->notes ?: null);
                session()->flash('status', 'Dokumen '.$document->requirement->name.' disetujui.');
            } else {
                $service->reject($document, auth()->user(), $this->notes);
                session()->flash('status', 'Dokumen '.$document->requirement->name.' ditolak dan pendaftar diminta memperbaiki.');
            }
        } catch (RuntimeException $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->closeReview();
    }

    public function render()
    {
        $documents = ApplicationDocument::query()
            ->whereHas('application', fn ($query) => $query
                ->visibleTo(auth()->user())
                ->where('status', '!=', ApplicationStatus::Draft->value))
            ->with(['application.user', 'application.firstChoice', 'requirement', 'verifier'])
            ->whereNotNull('file_path')
            ->where('status', '!=', DocumentStatus::Draft->value)
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->requirement !== '', fn ($query) => $query->where('document_requirement_id', (int) $this->requirement))
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->whereHas('application', function ($application) use ($term) {
                    $application->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
                });
            })
            ->latest('uploaded_at')
            ->paginate(12);

        return view('livewire.admin.documents.verification-queue', [
            'documents' => $documents,
            'requirements' => DocumentRequirement::query()->orderBy('sort_order')->get(),
            'statuses' => DocumentStatus::verificationOptions(),
            'reviewing' => $this->reviewingId ? ApplicationDocument::with(['requirement', 'application.user'])->find($this->reviewingId) : null,
        ]);
    }
}
