<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\CommissionPayout;
use App\Models\Payment;
use App\Models\PaymentSubmission;
use App\Support\Audit;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function document(ApplicationDocument $document)
    {
        $this->authorize('download', $document);

        abort_unless($document->hasFile() && Storage::disk('local')->exists($document->file_path), 404, 'Berkas tidak ditemukan.');

        Audit::log(
            'files.document_downloaded',
            'Mengunduh dokumen pendaftar.',
            ['document_id' => $document->id, 'requirement_id' => $document->document_requirement_id],
            application: $document->application,
            subjectType: ApplicationDocument::class,
            subjectId: $document->id,
        );

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_name ?: basename($document->file_path),
            ['Content-Type' => $document->mime_type ?: 'application/octet-stream'],
        );
    }

    public function payment(Payment $payment)
    {
        $this->authorize('download', $payment);

        abort_unless($payment->hasProof() && Storage::disk('local')->exists($payment->proof_path), 404, 'Bukti pembayaran tidak ditemukan.');

        Audit::log(
            'files.payment_downloaded',
            'Mengunduh bukti pembayaran pendaftar.',
            ['payment_id' => $payment->id, 'invoice_number' => $payment->invoice_number],
            application: $payment->application,
            subjectType: Payment::class,
            subjectId: $payment->id,
        );

        return Storage::disk('local')->response(
            $payment->proof_path,
            'bukti-'.$payment->invoice_number.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION),
        );
    }

    public function payoutProof(CommissionPayout $payout)
    {
        $this->authorize('download', $payout);

        abort_unless($payout->proof_path && Storage::disk('local')->exists($payout->proof_path), 404, 'Bukti pembayaran komisi tidak ditemukan.');

        Audit::log(
            'files.payout_proof_downloaded',
            'Mengunduh bukti pembayaran komisi referer.',
            ['payout_id' => $payout->id, 'payout_number' => $payout->payout_number],
            subjectType: CommissionPayout::class,
            subjectId: $payout->id,
        );

        return Storage::disk('local')->response(
            $payout->proof_path,
            'bukti-'.$payout->payout_number.'.'.pathinfo($payout->proof_path, PATHINFO_EXTENSION),
        );
    }

    public function documentVersion(ApplicationDocumentVersion $version)
    {
        $this->authorize('download', $version);

        abort_unless($version->hasFile() && Storage::disk('local')->exists($version->file_path), 404, 'Versi berkas tidak ditemukan.');

        Audit::log(
            'files.document_version_downloaded',
            'Mengunduh versi dokumen pendaftar.',
            ['version_id' => $version->id, 'document_id' => $version->application_document_id],
            application: $version->application,
            subjectType: ApplicationDocumentVersion::class,
            subjectId: $version->id,
        );

        return Storage::disk('local')->response(
            $version->file_path,
            $version->original_name ?: basename($version->file_path),
            ['Content-Type' => $version->mime_type ?: 'application/octet-stream'],
        );
    }

    public function paymentSubmission(PaymentSubmission $submission)
    {
        $this->authorize('download', $submission);

        abort_unless($submission->hasProof() && Storage::disk('local')->exists($submission->proof_path), 404, 'Versi bukti pembayaran tidak ditemukan.');

        Audit::log(
            'files.payment_version_downloaded',
            'Mengunduh versi bukti pembayaran pendaftar.',
            ['submission_id' => $submission->id, 'payment_id' => $submission->payment_id],
            application: $submission->application,
            subjectType: PaymentSubmission::class,
            subjectId: $submission->id,
        );

        return Storage::disk('local')->response(
            $submission->proof_path,
            'bukti-'.$submission->payment->invoice_number.'-v'.$submission->version_number.'.'.pathinfo($submission->proof_path, PATHINFO_EXTENSION),
        );
    }
}
