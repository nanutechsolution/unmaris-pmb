@extends('layouts.public')
@section('title', 'Panduan Pendaftaran')

@section('content')
    <x-public.page-header title="Panduan Pendaftaran"
        description="Ikuti langkah berikut agar pendaftaran Anda selesai tanpa kendala." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        <ol class="relative space-y-4 before:absolute before:bottom-6 before:left-[27px] before:top-6 before:w-px before:bg-slate-200">
            @foreach ([
                ['Buat akun', 'Buka halaman Daftar, isi nama lengkap, nomor HP, email aktif, dan kata sandi. Verifikasi email melalui tautan yang dikirim ke inbox Anda.'],
                ['Lengkapi formulir', 'Isi data pribadi, pendidikan, orang tua/wali, serta pilihan jalur dan program studi. Simpan setiap langkah sebelum lanjut.'],
                ['Unggah dokumen', 'Unggah pas foto 4x6 latar biru, KTP, kartu keluarga, ijazah terakhir SMA/SMK/MA atau surat keterangan lulus, ijazah SMP, dan akta kelahiran. Pastikan file terbaca jelas.'],
                ['Ajukan pendaftaran', 'Setelah semua data dan dokumen wajib lengkap, tekan Ajukan Pendaftaran. Nomor pendaftaran Anda terbit setelah pengajuan terkirim.'],
                ['Bayar dan unggah bukti', 'Transfer sesuai nominal tagihan ke rekening resmi, lalu unggah bukti transfer pada menu Pembayaran.'],
                ['Tunggu verifikasi', 'Panitia memverifikasi pembayaran dan dokumen. Jika ada yang perlu diperbaiki, status akan berubah menjadi Perlu Perbaikan.'],
                ['Lihat hasil seleksi', 'Hasil seleksi muncul di menu Hasil setelah panitia mengumumkan keputusan.'],
            ] as $index => $step)
                <li class="flex gap-4 public-card relative p-5">
                    <span class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-unmaris-blue text-sm font-bold text-white ring-4 ring-white">{{ $index + 1 }}</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $step[0] }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $step[1] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-8 rounded-2xl border border-royal-100 bg-royal-50 p-5 text-sm text-royal-900">
            <p class="font-semibold">Tips keamanan</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-royal-800">
                <li>Jangan bagikan kata sandi akun kepada siapa pun.</li>
                <li>Pastikan nama penerima transfer adalah nama resmi yayasan/universitas.</li>
                <li>Simpan bukti transfer dan nomor pendaftaran Anda.</li>
            </ul>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Siap memulai langkah pertama?</p>
                <p class="mt-1 text-sm text-blue-100">Buat akun sekarang dan lengkapi formulir sesuai panduan.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
