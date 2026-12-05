<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi Pembayaran PMB</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; }
        .head { border-bottom: 3px solid #1d4ed8; padding-bottom: 12px; margin-bottom: 18px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .brand { font-size: 16px; font-weight: bold; color: #1e3a8a; }
        .brand small { display: block; font-size: 10px; font-weight: normal; color: #475569; margin-top: 2px; }
        .doc-title { text-align: right; font-size: 19px; font-weight: bold; color: #1d4ed8; }
        .doc-title small { display: block; font-size: 10px; font-weight: normal; color: #64748b; letter-spacing: 1px; margin-top: 3px; }
        .identity { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; }
        .identity table { width: 100%; border-collapse: collapse; }
        .identity td { padding: 3px 0; vertical-align: top; }
        .label { width: 150px; color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
        .value { font-weight: bold; color: #0f172a; }
        .amount-box { border: 2px solid #1d4ed8; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px; text-align: center; }
        .amount-box .amount { font-size: 22px; font-weight: bold; color: #1e3a8a; }
        .amount-box .words { margin-top: 4px; font-size: 11px; font-style: italic; color: #475569; }
        .status { display: inline-block; background: #dcfce7; color: #166534; border-radius: 999px; padding: 3px 10px; font-size: 10px; font-weight: bold; }
        .note { border-left: 3px solid #1d4ed8; background: #eff6ff; padding: 10px 12px; margin-bottom: 16px; }
        .note p { margin: 4px 0; line-height: 1.5; }
        .footer { margin-top: 26px; border-top: 1px solid #e2e8f0; padding-top: 10px; color: #64748b; font-size: 10px; line-height: 1.5; }
        .signature { margin-top: 30px; width: 100%; }
        .signature td { width: 50%; }
        .signature .line { margin-top: 48px; border-top: 1px solid #94a3b8; width: 190px; padding-top: 4px; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td>
                    <div class="brand">
                        UNIVERSITAS STELLA MARIS SUMBA
                        <small>Panitia Penerimaan Mahasiswa Baru &middot; PMB UNMARIS</small>
                    </div>
                </td>
                <td>
                    <div class="doc-title">
                        KUITANSI PEMBAYARAN
                        <small>{{ $payment->receipt_number }}</small>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="identity">
        <table>
            <tr>
                <td class="label">Nomor Kuitansi</td>
                <td class="value">{{ $payment->receipt_number }}</td>
                <td class="label">Nomor Tagihan</td>
                <td class="value">{{ $payment->invoice_number }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Pendaftaran</td>
                <td class="value">{{ $application?->registration_number ?? 'Belum diterbitkan' }}</td>
                <td class="label">Periode</td>
                <td class="value">{{ $application?->admissionPeriod?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nama Calon Mahasiswa</td>
                <td class="value">{{ $application?->applicantName() ?? '-' }}</td>
                <td class="label">Jalur Masuk</td>
                <td class="value">{{ $application?->admissionPath?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi Pilihan</td>
                <td class="value">{{ $application?->firstChoice?->name ?? '-' }}</td>
                <td class="label">Metode Pembayaran</td>
                <td class="value">{{ $payment->method?->name ?? '-' }}@if ($payment->method?->is_cash) (Tunai) @endif</td>
            </tr>
            <tr>
                <td class="label">Tanggal Transaksi</td>
                <td class="value">{{ $payment->paid_at?->translatedFormat('d M Y') ?? '-' }}</td>
                <td class="label">Status</td>
                <td><span class="status">LUNAS</span></td>
            </tr>
        </table>
    </div>

    <div class="amount-box">
        <div class="amount">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
        <div class="words"># {{ ucfirst($amountWords) }} rupiah #</div>
    </div>

    <div class="note">
        <p>Pembayaran biaya pendaftaran di atas telah dikonfirmasi oleh panitia PMB UNMARIS dan dinyatakan lunas.</p>
        @if ($payment->method?->is_cash)
            <p>Pembayaran dilakukan secara tunai langsung kepada petugas panitia penerima.</p>
        @endif
    </div>

    <table class="signature">
        <tr>
            <td>
                <p>Petugas Penerima / Verifikator,</p>
                <div class="line">{{ $payment->verifier?->name ?? 'Panitia PMB' }}</div>
            </td>
            <td style="text-align: right;">
                <p>Diterbitkan pada,<br>{{ $payment->receipt_issued_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
            </td>
        </tr>
    </table>

    <div class="footer">
        Kuitansi ini diterbitkan otomatis oleh sistem PMB UNMARIS setelah pembayaran dikonfirmasi. Simpan kuitansi ini sebagai bukti pembayaran resmi Anda.
    </div>
</body>
</html>
