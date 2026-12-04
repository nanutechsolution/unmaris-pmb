@extends('layouts.public')
@section('title', 'Panduan Pendaftaran')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Panduan Pendaftaran</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Ikuti langkah berikut agar pendaftaran Anda selesai tanpa kendala.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="space-y-4">
            @foreach ([
                ['Buat akun', 'Buka halaman Daftar, isi nama lengkap, nomor HP, email aktif, dan kata sandi. Verifikasi email melalui tautan yang dikirim ke inbox Anda.'],
                ['Lengkapi formulir', 'Isi data pribadi, pendidikan, orang tua/wali, serta pilihan jalur dan program studi. Simpan setiap langkah sebelum lanjut.'],
                ['Unggah dokumen', 'Unggah pas foto, KTP, kartu keluarga, ijazah/surat keterangan lulus, dan transkrip nilai. Pastikan file terbaca jelas.'],
                ['Ajukan pendaftaran', 'Setelah semua data dan dokumen wajib lengkap, klik Ajukan Pendaftaran. Sistem akan membuat nomor pendaftaran dan tagihan.'],
                ['Bayar dan unggah bukti', 'Transfer sesuai nominal tagihan ke rekening resmi, lalu unggah bukti transfer pada menu Pembayaran.'],
                ['Tunggu verifikasi', 'Panitia memverifikasi pembayaran dan dokumen. Jika ada yang perlu diperbaiki, status akan berubah menjadi Perlu Perbaikan.'],
                ['Lihat hasil seleksi', 'Hasil seleksi muncul di menu Hasil setelah panitia mengumumkan keputusan.'],
            ] as $index => $step)
                <div class="flex gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-unmaris-blue text-sm font-bold text-white">{{ $index + 1 }}</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $step[0] }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $step[1] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 rounded-xl border border-blue-100 bg-blue-50 p-5 text-sm text-blue-900">
            <p class="font-semibold">Tips keamanan</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-blue-800">
                <li>Jangan bagikan kata sandi akun kepada siapa pun.</li>
                <li>Pastikan nama penerima transfer adalah nama resmi yayasan/universitas.</li>
                <li>Simpan bukti transfer dan nomor pendaftaran Anda.</li>
            </ul>
        </div>
    </div>
@endsection
