<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SK Kepanitiaan</title>
    <style>
        @page { margin: 30px 36px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 11px; line-height: 1.5; }
        .head { border-bottom: 3px solid #1d4ed8; padding-bottom: 12px; margin-bottom: 18px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .brand { font-size: 16px; font-weight: bold; color: #1e3a8a; }
        .brand small { display: block; font-size: 10px; font-weight: normal; color: #475569; margin-top: 2px; }
        .doc-title { text-align: right; font-size: 17px; font-weight: bold; color: #1d4ed8; }
        .doc-title small { display: block; font-size: 9px; font-weight: normal; color: #64748b; letter-spacing: 1px; margin-top: 3px; }
        .center { text-align: center; }
        .title { font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: .6px; margin: 0; }
        .number { margin: 3px 0 16px; color: #475569; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 3px 0; vertical-align: top; }
        .meta .label { width: 130px; color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: .4px; }
        .meta .value { font-weight: bold; color: #0f172a; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: .6px; color: #1d4ed8; margin: 18px 0 8px; }
        .members { width: 100%; border-collapse: collapse; }
        .members th { background: #eff6ff; color: #1e3a8a; font-size: 9px; text-transform: uppercase; letter-spacing: .4px; text-align: left; padding: 7px 8px; border: 1px solid #cbd5e1; }
        .members td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        .members tr:nth-child(even) td { background: #f8fafc; }
        .status { display: inline-block; border-radius: 999px; padding: 1px 8px; font-size: 9px; font-weight: bold; }
        .status-active { background: #dcfce7; color: #166534; }
        .note { margin-top: 10px; color: #64748b; font-size: 9px; }
        .signature { margin-top: 30px; width: 100%; }
        .signature td { width: 50%; }
        .signature .line { margin-top: 48px; border-top: 1px solid #94a3b8; width: 190px; padding-top: 4px; font-size: 10px; color: #475569; }
        .footer { margin-top: 26px; border-top: 1px solid #e2e8f0; padding-top: 9px; color: #64748b; font-size: 9px; line-height: 1.5; }
    </style>
</head>
<body>
    @php
        $committee = $snapshot['committee'] ?? [];
        $members = $snapshot['members'] ?? [];
        $decreeDate = \Illuminate\Support\Carbon::parse($snapshot['decree_date'] ?? now())->translatedFormat('d F Y');
        $issuedAt = \Illuminate\Support\Carbon::parse($snapshot['issued_at'] ?? now())->translatedFormat('d F Y H:i');
        $type = \App\Enums\CommitteeDecreeType::tryFrom($snapshot['type'] ?? '')
            ?? \App\Enums\CommitteeDecreeType::Initial;
    @endphp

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
                        SURAT KEPUTUSAN
                        <small>{{ $type->label() }}</small>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="center">
        <p class="title">Susunan Kepanitiaan</p>
        <p class="number">Nomor: {{ $snapshot['number'] ?? '......../......../........' }}</p>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Nama Kepanitiaan</td>
            <td class="value">{{ $committee['name'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tahun Akademik</td>
            <td class="value">{{ $committee['academic_year'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jenis SK</td>
            <td class="value">{{ $type->label() }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal SK</td>
            <td class="value">{{ $decreeDate }}</td>
        </tr>
        @if (! empty($committee['description']))
            <tr>
                <td class="label">Deskripsi</td>
                <td class="value" style="font-weight:normal">{{ $committee['description'] }}</td>
            </tr>
        @endif
    </table>

    <p class="section-title">Susunan Anggota Aktif Saat Penerbitan</p>
    <table class="members">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Nama</th>
                <th style="width:120px">Jabatan</th>
                <th style="width:90px">Mulai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($members as $member)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <strong>{{ $member['name'] ?? 'Akun dihapus' }}</strong>
                        @if (! empty($member['email']))
                            <br><span style="color:#64748b;font-size:9px">{{ $member['email'] }}</span>
                        @endif
                    </td>
                    <td>{{ $member['position_label'] ?? '-' }}</td>
                    <td>
                        {{ ! empty($member['joined_at']) ? \Illuminate\Support\Carbon::parse($member['joined_at'])->translatedFormat('d M Y') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center;color:#64748b">Tidak ada anggota aktif saat SK diterbitkan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">
        Dokumen ini merupakan snapshot saat diterbitkan. Perubahan anggota atau jabatan setelah tanggal penerbitan
        tidak mengubah isi SK ini. Untuk perubahan susunan, terbitkan SK Perubahan atau Addendum baru.
    </p>

    <table class="signature">
        <tr>
            <td>
                <div style="font-size:10px;color:#475569">Mengetahui,</div>
                <div class="line">Pimpinan Universitas</div>
            </td>
            <td style="text-align:right">
                <div style="font-size:10px;color:#475569">Ditetapkan pada {{ $decreeDate }},</div>
                <div class="line" style="margin-left:auto">Ketua Panitia</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        SK diterbitkan dari sistem PMB UNMARIS pada {{ $issuedAt }}.
        Jabatan kepanitiaan tidak mengubah peran aplikasi maupun hak akses akun pengguna.
    </div>
</body>
</html>
