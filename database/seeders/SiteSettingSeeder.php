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
            ['key' => 'pmb_tagline', 'value' => 'Membangun generasi unggul dari tanah Sumba.', 'group' => 'identity', 'type' => 'string'],
            ['key' => 'registration_fee_note', 'value' => 'Biaya pendaftaran sesuai jalur yang dipilih dan tercantum pada tagihan.', 'group' => 'admission', 'type' => 'string'],
            ['key' => 'payment_instructions', 'value' => 'Transfer sesuai nominal tagihan ke salah satu rekening resmi, lalu unggah bukti transfer pada portal pendaftaran.', 'group' => 'admission', 'type' => 'string'],
        ];

        foreach ($settings as $setting) {
            SiteSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        app(SettingService::class)->flush();
    }
}
