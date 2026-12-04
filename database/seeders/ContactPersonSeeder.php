<?php

namespace Database\Seeders;

use App\Models\ContactPerson;
use Illuminate\Database\Seeder;

class ContactPersonSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = [
            ['name' => 'Pak Yolen', 'position' => 'Panitia PMB', 'phone' => '6281216156883', 'sort_order' => 1],
            ['name' => 'Ibu Ritha', 'position' => 'Panitia PMB', 'phone' => '6281237584754', 'sort_order' => 2],
            ['name' => 'Pak Alex Popo', 'position' => 'Panitia PMB', 'phone' => '6282122139190', 'sort_order' => 3],
            ['name' => 'Ibu Ningsi', 'position' => 'Panitia PMB', 'phone' => '6282139649085', 'sort_order' => 4],
        ];

        foreach ($contacts as $contact) {
            ContactPerson::updateOrCreate(
                ['phone' => $contact['phone']],
                $contact + ['is_active' => true],
            );
        }
    }
}
