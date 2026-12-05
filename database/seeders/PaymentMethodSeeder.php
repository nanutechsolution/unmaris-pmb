<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Rekening resmi yang sudah tercatat pada konfigurasi proyek.
     */
    public function run(): void
    {
        $methods = [
            ['code' => 'BRI', 'name' => 'Bank BRI', 'account_number' => '21860-10007-26301', 'account_holder' => 'YAYASAN PENDIDIKAN ST. YOSEP FREINADEMETZ', 'sort_order' => 1],
            ['code' => 'BNI', 'name' => 'Bank BNI', 'account_number' => '04571-35868', 'account_holder' => 'UNIVERSITAS STELLA MARIS', 'sort_order' => 2],
            ['code' => 'MANDIRI', 'name' => 'Bank Mandiri', 'account_number' => '137-00-0703016-5', 'account_holder' => 'YAYASAN ST YOSEP FREINADEMETZ', 'sort_order' => 3],
            ['code' => 'CASH', 'name' => 'Tunai (Cash)', 'account_number' => '-', 'account_holder' => 'Panitia PMB UNMARIS', 'sort_order' => 99, 'is_cash' => true],
        ];

        foreach ($methods as $method) {
            $payload = $method + [
                'instructions' => ! empty($method['is_cash'])
                    ? 'Bayar tunai langsung kepada panitia PMB. Petugas akan menerbitkan kuitansi resmi setelah pembayaran dikonfirmasi.'
                    : 'Transfer sesuai nominal tagihan, lalu unggah bukti transfer pada portal pendaftaran.',
                'is_active' => true,
            ];

            $existing = PaymentMethod::query()->where('code', $method['code'])->first();

            if ($existing) {
                // Keep the administrator's active/inactive decision.
                $existing->fill(array_diff_key($payload, array_flip(['code', 'is_active'])))->save();

                continue;
            }

            PaymentMethod::create($payload);
        }
    }
}
