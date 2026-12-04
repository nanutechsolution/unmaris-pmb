<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Ujian</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; }
        .head { border-bottom: 3px solid #1d4ed8; padding-bottom: 12px; margin-bottom: 18px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .brand { font-size: 17px; font-weight: bold; color: #1e3a8a; }
        .brand small { display: block; font-size: 10px; font-weight: normal; color: #475569; margin-top: 2px; }
        .doc-title { text-align: right; font-size: 20px; font-weight: bold; color: #1d4ed8; }
        .doc-title small { display: block; font-size: 10px; font-weight: normal; color: #64748b; letter-spacing: 1px; margin-top: 3px; }
        .identity { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; }
        .identity table { width: 100%; border-collapse: collapse; }
        .identity td { padding: 3px 0; vertical-align: top; }
        .label { width: 130px; color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
        .value { font-weight: bold; color: #0f172a; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: .8px; color: #1d4ed8; margin: 0 0 8px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid td { border: 1px solid #cbd5e1; padding: 9px 11px; width: 50%; vertical-align: top; }
        .grid .lbl { display: block; color: #64748b; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 3px; }
        .grid .val { font-weight: bold; font-size: 12px; }
        .instructions { border-left: 3px solid #1d4ed8; background: #eff6ff; padding: 10px 12px; margin-bottom: 16px; }
        .instructions p { margin: 4px 0 0; line-height: 1.5; }
        .status { display: inline-block; background: #dcfce7; color: #166534; border-radius: 999px; padding: 3px 10px; font-size: 10px; font-weight: bold; }
        .footer { margin-top: 26px; border-top: 1px solid #e2e8f0; padding-top: 10px; color: #64748b; font-size: 10px; line-height: 1.5; }
        .signature { margin-top: 24px; width: 100%; }
        .signature td { width: 50%; }
        .signature .line { margin-top: 42px; border-top: 1px solid #94a3b8; width: 180px; padding-top: 4px; font-size: 10px; color: #475569; }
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
                        KARTU UJIAN
                        <small>{{ $schedule?->exam_type?->label() }}</small>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="identity">
        <table>
            <tr>
                <td class="label">Nomor Pendaftaran</td>
                <td class="value">{{ $application?->registration_number ?? '-' }}</td>
                <td class="label">Status Penempatan</td>
                <td><span class="status">{{ $participant->status->label() }}</span></td>
            </tr>
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="value">{{ $application?->applicantName() ?? '-' }}</td>
                <td class="label">NIK</td>
                <td class="value">{{ $application?->snapshotProfile?->nik ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">NISN</td>
                <td class="value">{{ $application?->snapshotProfile?->nisn ?? '-' }}</td>
                <td class="label">Program Studi</td>
                <td class="value">{{ $application?->firstChoice?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Jalur Penerimaan</td>
                <td class="value">{{ $application?->admissionPath?->name ?? '-' }}</td>
                <td class="label">Periode</td>
                <td class="value">{{ $application?->admissionPeriod?->name ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <p class="section-title">Detail Jadwal Ujian</p>
    <table class="grid">
        <tr>
            <td>
                <span class="lbl">Jenis Ujian</span>
                <span class="val">{{ $schedule?->exam_type?->label() ?? '-' }}</span>
            </td>
            <td>
                <span class="lbl">Tanggal</span>
                <span class="val">{{ $schedule?->exam_date?->translatedFormat('l, d F Y') ?? '-' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Sesi</span>
                <span class="val">{{ $session?->name ?? '-' }}</span>
            </td>
            <td>
                <span class="lbl">Waktu</span>
                <span class="val">{{ $session?->timeRange() ?? '-' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Lokasi</span>
                <span class="val">{{ $session?->location ?? '-' }}</span>
            </td>
            <td>
                <span class="lbl">Gedung / Ruang</span>
                <span class="val">
                    {{ $session?->building ?? '-' }}
                    @if ($session?->room) / {{ $session->room }} @endif
                </span>
            </td>
        </tr>
    </table>

    @if ($schedule?->instructions)
        <div class="instructions">
            <p class="section-title" style="margin-bottom:0">Petunjuk Peserta</p>
            <p>{!! nl2br(e($schedule->instructions)) !!}</p>
        </div>
    @endif

    <div class="instructions" style="background:#f8fafc;border-left-color:#64748b">
        <p class="section-title" style="margin-bottom:0">Ketentuan</p>
        <p>
            Bawa kartu ujian ini beserta dokumen identitas asli (KTP/Kartu Pelajar). Hadir minimal 30 menit sebelum
            ujian dimulai. Peserta yang tidak hadir tanpa alasan dianggap mengundurkan diri dari tahap ujian ini.
        </p>
    </div>

    <table class="signature">
        <tr>
            <td>
                <div style="font-size:10px;color:#475569">Peserta,</div>
                <div class="line">{{ $application?->applicantName() ?? '-' }}</div>
            </td>
            <td style="text-align:right">
                <div style="font-size:10px;color:#475569">Panitia PMB,</div>
                <div class="line" style="margin-left:auto">Panitia Penerimaan Mahasiswa Baru</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini dicetak dari sistem PMB UNMARIS pada {{ now()->translatedFormat('d F Y H:i') }}.
        Kartu ujian sah hanya selama jadwal telah dipublikasikan dan penempatan masih aktif.
    </div>
</body>
</html>
