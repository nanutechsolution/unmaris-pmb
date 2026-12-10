<?php

namespace App\Livewire\Admin\Documents;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequirement;
use App\Services\DocumentService;
use Illuminate\Auth\Access\AuthorizationException;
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

    public int $perPage = 12;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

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
        // Page access is view-only; approve/reject actions are gated
        // separately (permission + task assignment) on open and confirm.
        Gate::authorize('documents.view');
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = 'pending';
        $this->requirement = '';
        $this->resetPage();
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

        try {
            Gate::authorize('verify', $document);
        } catch (AuthorizationException) {
            $this->addError('review', 'Anda tidak memiliki penugasan untuk memverifikasi dokumen ini.');

            return;
        }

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

        try {
            Gate::authorize('verify', $document);
        } catch (AuthorizationException) {
            $this->addError('review', 'Anda tidak memiliki penugasan untuk memverifikasi dokumen ini. Tindakan tidak dijalankan; periksa kembali penugasan Anda.');

            return;
        }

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
            ->with(['application.staffAssignments' => fn ($query) => $query
                ->whereIn('status', [AssignmentStatus::Assigned->value, AssignmentStatus::InProgress->value])
                ->with('user')])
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
            ->when($this->status === DocumentStatus::Pending->value, fn ($query) => $query->orderBy('uploaded_at')->orderBy('id'))
            ->when($this->status !== DocumentStatus::Pending->value, fn ($query) => $query->latest('uploaded_at'))
            ->paginate($this->perPage);

        return view('livewire.admin.documents.verification-queue', [
            'documents' => $documents,
            'requirements' => DocumentRequirement::query()->orderBy('sort_order')->get(),
            'statuses' => DocumentStatus::verificationOptions(),
            'reviewing' => $this->reviewingId ? ApplicationDocument::with(['requirement', 'application.user'])->find($this->reviewingId) : null,
        ]);
    }
}
