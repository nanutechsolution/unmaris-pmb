<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\Payment;
use App\Models\PaymentSubmission;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function document(ApplicationDocument $document)
    {
        $this->authorize('view', $document);

        abort_unless($document->hasFile() && Storage::disk('local')->exists($document->file_path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_name ?: basename($document->file_path),
            ['Content-Type' => $document->mime_type ?: 'application/octet-stream'],
        );
    }

    public function payment(Payment $payment)
    {
        $this->authorize('view', $payment);

        abort_unless($payment->hasProof() && Storage::disk('local')->exists($payment->proof_path), 404, 'Bukti pembayaran tidak ditemukan.');

        return Storage::disk('local')->response(
            $payment->proof_path,
            'bukti-'.$payment->invoice_number.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION),
        );
    }

    public function documentVersion(ApplicationDocumentVersion $version)
    {
        $this->authorize('view', $version);

        abort_unless($version->hasFile() && Storage::disk('local')->exists($version->file_path), 404, 'Versi berkas tidak ditemukan.');

        return Storage::disk('local')->response(
            $version->file_path,
            $version->original_name ?: basename($version->file_path),
            ['Content-Type' => $version->mime_type ?: 'application/octet-stream'],
        );
    }

    public function paymentSubmission(PaymentSubmission $submission)
    {
        $this->authorize('view', $submission);

        abort_unless($submission->hasProof() && Storage::disk('local')->exists($submission->proof_path), 404, 'Versi bukti pembayaran tidak ditemukan.');

        return Storage::disk('local')->response(
            $submission->proof_path,
            'bukti-'.$submission->payment->invoice_number.'-v'.$submission->version_number.'.'.pathinfo($submission->proof_path, PATHINFO_EXTENSION),
        );
    }
}
