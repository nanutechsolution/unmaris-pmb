<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'campus_name', 'value' => 'Universitas Stella Maris Sumba', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_short_name', 'value' => 'UNMARIS', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_address', 'value' => 'Jl. Karya Kasih No. 5, Tambolaka, Kabupaten Sumba Barat Daya', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_email', 'value' => 'pmb@unmaris.ac.id', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_whatsapp', 'value' => '6281216156883', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'pmb_tagline', 'value' => 'Membangun Generasi Digital, Inovatif, dan Berdaya Saing.', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'registration_fee_note', 'value' => 'Biaya pendaftaran sesuai jalur yang dipilih dan tercantum pada tagihan di portal camaba. Biaya pendidikan per program studi dapat dibayar dalam 3 tahap (Tahap I 50%, Tahap II 25%, Tahap III 25%). Dana pembangunan gratis.', 'group' => 'admission', 'type' => 'string'],
            ['key' => 'payment_instructions', 'value' => 'Transfer sesuai nominal tagihan ke salah satu rekening resmi, lalu unggah bukti transfer pada portal pendaftaran.', 'group' => 'admission', 'type' => 'string'],
            // Media sosial resmi dari brosur PMB 2027/2028. Brosur hanya
            // mencantumkan nama halaman Facebook ("Universitas Stella Maris
            // Sumba Official") tanpa alamat URL, jadi kolom Facebook
            // dikosongkan untuk diisi panitia dari panel Pengaturan.
            ['key' => 'campus_instagram', 'value' => 'https://www.instagram.com/daily.unmaris', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_tiktok', 'value' => 'https://www.tiktok.com/@daily.unmaris', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_facebook', 'value' => '', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'campus_youtube', 'value' => 'https://www.youtube.com/@UnmarisTalks', 'group' => 'identity', 'type' => 'string'],
        ];

        foreach ($settings as $setting) {
            // Jangan menimpa URL Facebook yang sudah diisi admin dengan
            // nilai awal kosong dari seeder.
            if ($setting['key'] === 'campus_facebook' && $setting['value'] === ''
                && SiteSetting::query()->where('key', 'campus_facebook')->where('value', '!=', '')->exists()) {
                continue;
            }

            SiteSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        app(SettingService::class)->flush();
    }
}
