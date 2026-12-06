<?php

namespace App\Livewire\Camaba;

use App\Enums\ApplicationStatus;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequirement;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

#[Layout('layouts.camaba')]
class Documents extends CamabaComponent
{
    use ThrottlesActions;
    use WithFileUploads;

    /** @var array<int, mixed> */
    public array $uploads = [];

    public ?string $statusMessage = null;

    /**
     * Upload immediately once Livewire has finished receiving the file. This
     * avoids the race where a user clicks "Unggah" before the temporary
     * upload has completed and the component still sees an empty value.
     */
    public function updatedUploads(mixed $value, string $key): void
    {
        if (! $value instanceof UploadedFile || ! ctype_digit($key)) {
            return;
        }

        $this->upload((int) $key);
    }

    public function upload(int $requirementId): void
    {
        $file = $this->uploads[$requirementId] ?? null;

        if (! $file instanceof UploadedFile) {
            return;
        }

        $this->statusMessage = null;

        try {
            $this->throttleAction('document-upload', 'uploads', 20, 60, 'Terlalu banyak unggahan. Tunggu sebentar lalu coba lagi.');

            if (! $this->application || ! $this->application->isEditable()) {
                $this->addError('uploads', 'Pendaftaran sudah dikirim. Dokumen tidak dapat diubah.');

                return;
            }

            $requirement = DocumentRequirement::query()
                ->active()
                ->where('id', $requirementId)
                ->where(function ($query) {
                    $query->whereNull('admission_period_id')
                        ->orWhere('admission_period_id', $this->application->admission_period_id);
                })
                ->first();

            if (! $requirement) {
                $this->addError('uploads', 'Persyaratan dokumen tidak ditemukan.');

                return;
            }

            $extensions = $requirement->extensions();

            $this->validate([
                'uploads.'.$requirementId => ['required', 'file', 'max:'.$requirement->max_size_kb, 'mimes:'.implode(',', $extensions)],
            ], [
                'uploads.'.$requirementId.'.required' => 'Pilih file untuk '.$requirement->name.'.',
                'uploads.'.$requirementId.'.max' => 'Ukuran file '.$requirement->name.' maksimal '.number_format($requirement->max_size_kb / 1024, 1).' MB.',
                'uploads.'.$requirementId.'.mimes' => 'Format file '.$requirement->name.' harus: '.strtoupper(implode(', ', $extensions)).'.',
            ]);

            app(DocumentService::class)->upload($this->application, $requirement, $file);

            $this->refreshApplication();
            $this->dispatch('document-uploaded', requirementId: $requirementId);

            $this->statusMessage = $this->application?->status === ApplicationStatus::Draft
                ? $requirement->name.' tersimpan sebagai draft. Berkas baru dikirim ke panitia setelah Anda mengajukan pendaftaran.'
                : $requirement->name.' tersimpan. Kirim ulang pendaftaran agar panitia dapat memverifikasi berkas pengganti.';
        } catch (ValidationException $exception) {
            // Set the bag manually instead of rethrowing: this hook runs while
            // Livewire is finishing the temporary upload and an exception here
            // would be handled as an upload failure rather than a field error.
            $this->setErrorBag($exception->errors());
        } catch (RuntimeException $exception) {
            $this->addError('uploads', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('uploads', 'Berkas gagal diunggah. Periksa koneksi Anda lalu coba lagi.');
        } finally {
            // Reset the binding so the browser also clears the native file input.
            $this->uploads[$requirementId] = null;
        }
    }

    public function submit(ApplicationService $service): void
    {
        if (! $this->application) {
            return;
        }

        try {
            $this->throttleAction('application-submit', 'submit', 5, 300, 'Terlalu banyak percobaan pengajuan. Tunggu beberapa menit lalu coba lagi.');

            $service->submit($this->application);
            $this->refreshApplication();
            // Verified payment is a submission blocker, so a successful
            // submission never asks for payment again: the applicant goes
            // to the dashboard, which shows the actual status (waiting for
            // the committee's review) as the next action.
            session()->flash('status', 'Pendaftaran berhasil diajukan. Pendaftaran Anda sedang menunggu pemeriksaan panitia.');
            $this->redirect(route('camaba.dashboard', absolute: false), navigate: true);
        } catch (RuntimeException $exception) {
            $this->refreshApplication();
            // Same single source the disabled-button list and the backend
            // use, so the failure explanation can never disagree with them.
            $blockers = $this->application?->submissionBlockers() ?? [];
            $this->addError('submit', $blockers !== [] ? implode(' ', $blockers) : $exception->getMessage());
        }
    }

    public function documentFor(DocumentRequirement $requirement): ?ApplicationDocument
    {
        return $this->application?->documents->firstWhere('document_requirement_id', $requirement->id);
    }

    public function render()
    {
        return view('livewire.camaba.documents', [
            'requirements' => $this->application?->allDocumentRequirements() ?? collect(),
            // Same single source the backend submit re-validates with.
            'submissionBlockers' => $this->application?->submissionBlockers() ?? [],
        ]);
    }
}
