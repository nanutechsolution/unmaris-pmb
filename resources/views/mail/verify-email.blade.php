<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Email PMB UNMARIS</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#1e3a8a;padding:20px 28px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;padding-right:12px;">
                                        <img src="{{ asset('images/logo.png') }}" alt="Universitas Stella Maris Sumba" width="44" height="44" style="display:block;border:0;background-color:#ffffff;border-radius:8px;padding:4px;">
                                    </td>
                                    <td style="vertical-align:middle;">
                                        <p style="margin:0;font-size:15px;font-weight:bold;color:#ffffff;letter-spacing:0.02em;">UNIVERSITAS STELLA MARIS SUMBA</p>
                                        <p style="margin:2px 0 0;font-size:12px;color:#fde047;">Portal Penerimaan Mahasiswa Baru</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:#0f172a;">Verifikasi Alamat Email</h1>
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334155;">
                                Halo, <strong>{{ $userName }}</strong>.
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">
                                Terima kasih telah mendaftar di Portal PMB Universitas Stella Maris Sumba.
                                Klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akses portal.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#1e3a8a;">
                                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                           style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                                            Verifikasi Email
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#64748b;">
                                Tautan ini berlaku selama {{ $expiresInMinutes }} menit dan hanya dapat digunakan satu kali.
                                Jika tombol di atas tidak berfungsi, salin dan buka alamat berikut di browser Anda:
                            </p>
                            <p style="margin:0 0 20px;font-size:12px;line-height:1.5;color:#1e3a8a;word-break:break-all;">
                                {{ $url }}
                            </p>
                            <p style="margin:0;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.6;color:#64748b;">
                                Jika Anda tidak merasa membuat akun di Portal PMB UNMARIS, abaikan email ini.
                                Bila alamat email Anda salah, masuk ke portal lalu ubah melalui halaman Profil.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:11px;line-height:1.6;color:#64748b;">
                                Email ini dikirim otomatis oleh sistem, mohon tidak membalas pesan ini.<br>
                                Panitia PMB Universitas Stella Maris Sumba
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
