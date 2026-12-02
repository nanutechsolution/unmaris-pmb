<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Surat Keterangan Lulus - PMB UNMARIS</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #fefce8;
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
        }
        .card {
            width: 100%;
            max-width: 620px;
            background: #ffffff;
            border: 4px solid #1e3a8a;
            border-radius: 16px;
            box-shadow: 8px 8px 0 #000000;
            overflow: hidden;
        }
        .head {
            background: #1e3a8a;
            color: #ffffff;
            padding: 24px;
            text-align: center;
        }
        .head h1 { margin: 0 0 6px; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .head p { margin: 0; font-size: 12px; opacity: .85; }
        .body { padding: 24px; }
        .badge {
            display: block;
            width: fit-content;
            margin: 0 auto 20px;
            padding: 8px 18px;
            border: 2px solid #166534;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 9px 0; border-bottom: 1px solid #e5e7eb; vertical-align: top; font-size: 14px; }
        td.label { width: 42%; color: #6b7280; font-weight: bold; }
        td.value { font-weight: bold; }
        .note {
            margin-top: 22px;
            padding: 12px;
            border: 2px dashed #9ca3af;
            border-radius: 8px;
            background: #f9fafb;
            color: #4b5563;
            font-size: 12px;
            line-height: 1.5;
        }
        .foot {
            margin-top: 18px;
            text-align: center;
            font-size: 11px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="head">
            <h1>Verifikasi Dokumen PMB</h1>
            <p>Universitas Stella Maris Sumba</p>
        </div>

        <div class="body">
            <span class="badge">Dokumen Valid</span>

            <table>
                <tr>
                    <td class="label">Nama Lengkap</td>
                    <td class="value">{{ strtoupper($pendaftar->user->name) }}</td>
                </tr>
                <tr>
                    <td class="label">Nomor Pendaftaran</td>
                    <td class="value">REG-{{ str_pad($pendaftar->id, 5, '0', STR_PAD_LEFT) }}</td>
                </tr>
                <tr>
                    <td class="label">NISN</td>
                    <td class="value">{{ $pendaftar->nisn ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Program Studi Diterima</td>
                    <td class="value">{{ $pendaftar->prodi_diterima ?: ($pendaftar->pilihan_prodi_1 ?: '-') }}</td>
                </tr>
                <tr>
                    <td class="label">Tahun Akademik</td>
                    <td class="value">{{ $pendaftar->gelombang?->tahun_akademik ?: 'Belum diisi' }}</td>
                </tr>
                <tr>
                    <td class="label">Gelombang</td>
                    <td class="value">{{ $pendaftar->gelombang?->nama_gelombang ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Status</td>
                    <td class="value">LULUS SELEKSI</td>
                </tr>
            </table>

            <div class="note">
                Dokumen ini terverifikasi sebagai Surat Keterangan Lulus Seleksi Penerimaan
                Mahasiswa Baru UNMARIS. Data ditampilkan langsung dari basis data PMB dan
                hanya berlaku untuk pendaftar di atas.
            </div>

            <div class="foot">
                &copy; {{ date('Y') }} PMB UNMARIS. All rights reserved.
            </div>
        </div>
    </main>
</body>
</html>
