<?php

namespace App\Enums;

/**
 * How the applicant heard about PMB UNMARIS (promotional effectiveness
 * tracking only). This is deliberately separate from the internal referrer
 * record (who brought the applicant, entered by PMB officers): applicants
 * never fill in referrer identity or see commission information.
 */
enum RegistrationSource: string
{
    case BrosurFlyer = 'brosur';
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case TikTok = 'tiktok';
    case YouTube = 'youtube';
    case WebsiteResmi = 'website_resmi';
    case WhatsApp = 'whatsapp';
    case KeluargaTeman = 'keluarga_teman';
    case KegiatanSosialisasi = 'kegiatan_sosialisasi';
    case KunjunganKampus = 'kunjungan_kampus';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::BrosurFlyer => 'Brosur / Flyer',
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::TikTok => 'TikTok',
            self::YouTube => 'YouTube',
            self::WebsiteResmi => 'Website Resmi',
            self::WhatsApp => 'WhatsApp',
            self::KeluargaTeman => 'Keluarga / Teman',
            self::KegiatanSosialisasi => 'Kegiatan Sosialisasi',
            self::KunjunganKampus => 'Kunjungan Langsung ke Kampus',
            self::Lainnya => 'Lainnya',
        };
    }

    /**
     * Human label for any stored value, including legacy values written by
     * the previous flow (kept readable, never rewritten).
     */
    public static function labelFor(?string $value): string
    {
        if ($value === null || $value === '') {
            return self::WebsiteResmi->label();
        }

        $source = self::tryFrom($value);
        if ($source) {
            return $source->label();
        }

        return match ($value) {
            'mandiri' => 'Mandiri (data lama)',
            'rekomendasi_mahasiswa' => 'Rekomendasi mahasiswa (data lama)',
            'rekomendasi_dosen_staf' => 'Rekomendasi dosen/staf (data lama)',
            'petugas_pmb' => 'Dibantu petugas PMB (data lama)',
            'mitra' => 'Mitra (data lama)',
            default => ucfirst(str_replace('_', ' ', $value)),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $source) => [$source->value => $source->label()])
            ->all();
    }
}
