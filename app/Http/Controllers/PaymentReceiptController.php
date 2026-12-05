<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentReceiptController extends Controller
{
    /**
     * Official payment receipt (kuitansi). Issued only for confirmed
     * payments — a transfer proof upload alone never reaches this point.
     */
    public function __invoke(Payment $payment)
    {
        $this->authorize('view', $payment);

        abort_unless(
            $payment->status === PaymentStatus::Verified && filled($payment->receipt_number),
            404,
            'Kuitansi hanya tersedia setelah pembayaran dikonfirmasi.'
        );

        $payment->load([
            'application.user',
            'application.admissionPeriod',
            'application.admissionPath',
            'application.firstChoice',
            'method',
            'verifier',
            'activeSubmission',
        ]);

        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'payment' => $payment,
            'application' => $payment->application,
            'amountWords' => $this->terbilang((int) round((float) $payment->amount)),
        ])->setPaper('a4');

        return $pdf->download('kuitansi-'.$payment->receipt_number.'.pdf');
    }

    private function terbilang(int $value): string
    {
        $units = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($value < 12) {
            return $units[$value];
        }
        if ($value < 20) {
            return $this->terbilang($value - 10).' belas';
        }
        if ($value < 100) {
            return $this->terbilang(intdiv($value, 10)).' puluh '.$this->terbilang($value % 10);
        }
        if ($value < 200) {
            return 'seratus '.$this->terbilang($value - 100);
        }
        if ($value < 1000) {
            return $this->terbilang(intdiv($value, 100)).' ratus '.$this->terbilang($value % 100);
        }
        if ($value < 2000) {
            return 'seribu '.$this->terbilang($value - 1000);
        }
        if ($value < 1_000_000) {
            return $this->terbilang(intdiv($value, 1000)).' ribu '.$this->terbilang($value % 1000);
        }
        if ($value < 1_000_000_000) {
            return $this->terbilang(intdiv($value, 1_000_000)).' juta '.$this->terbilang($value % 1_000_000);
        }
        if ($value < 1_000_000_000_000) {
            return $this->terbilang(intdiv($value, 1_000_000_000)).' miliar '.$this->terbilang($value % 1_000_000_000);
        }

        return trim($this->terbilang(intdiv($value, 1_000_000_000_000)).' triliun '.$this->terbilang($value % 1_000_000_000_000));
    }
}
