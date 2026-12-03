@props(['type' => 'pendaftaran', 'value' => null, 'label' => null, 'dot' => true])

@php
    $maps = [
        'pendaftaran' => [
            'draft' => ['label' => 'Draft', 'tone' => 'slate'],
            'submit' => ['label' => 'Submit', 'tone' => 'blue'],
            'verifikasi' => ['label' => 'Verifikasi', 'tone' => 'yellow'],
            'lulus' => ['label' => 'Lulus', 'tone' => 'green'],
            'gagal' => ['label' => 'Gagal', 'tone' => 'red'],
            'perbaikan' => ['label' => 'Perbaikan', 'tone' => 'orange'],
        ],
        'pembayaran' => [
            'belum_bayar' => ['label' => 'Belum bayar', 'tone' => 'slate'],
            'menunggu_verifikasi' => ['label' => 'Menunggu verifikasi', 'tone' => 'yellow'],
            'lunas' => ['label' => 'Lunas', 'tone' => 'green'],
            'ditolak' => ['label' => 'Ditolak', 'tone' => 'red'],
        ],
        'reward' => [
            'eligible' => ['label' => 'Eligible', 'tone' => 'yellow'],
            'paid' => ['label' => 'Paid', 'tone' => 'green'],
            'cancelled' => ['label' => 'Cancelled', 'tone' => 'red'],
        ],
        'gelombang' => [
            'dibuka' => ['label' => 'Dibuka', 'tone' => 'green'],
            'akan_datang' => ['label' => 'Akan datang', 'tone' => 'yellow'],
            'ditutup' => ['label' => 'Ditutup', 'tone' => 'red'],
            'selesai' => ['label' => 'Selesai', 'tone' => 'slate'],
        ],
        'sync' => [
            '1' => ['label' => 'Tersinkron', 'tone' => 'green'],
            '0' => ['label' => 'Belum sync', 'tone' => 'slate'],
        ],
        'dokumen' => [
            'approved' => ['label' => 'Valid', 'tone' => 'green'],
            'rejected' => ['label' => 'Ditolak', 'tone' => 'red'],
            'pending' => ['label' => 'Menunggu', 'tone' => 'yellow'],
        ],
    ];

    $key = is_bool($value) ? (string) (int) $value : (string) $value;
    $meta = $maps[$type][$key] ?? ['label' => $key !== '' ? ucfirst(str_replace('_', ' ', $key)) : '-', 'tone' => 'slate'];
@endphp

<x-admin.badge :tone="$meta['tone']" :dot="$dot">{{ $label ?? $meta['label'] }}</x-admin.badge>
