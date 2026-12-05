<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('contact_persons')->orderBy('id')->get();
        $groups = [];

        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row->phone);

            if ($phone === '') {
                DB::table('contact_persons')->where('id', $row->id)->delete();

                continue;
            }

            $groups[$phone][] = $row;
        }

        foreach ($groups as $phone => $group) {
            $keeper = array_shift($group);

            foreach ($group as $duplicate) {
                $updates = [];

                foreach (['name', 'position', 'email'] as $column) {
                    if (blank($keeper->{$column}) && filled($duplicate->{$column})) {
                        $updates[$column] = $duplicate->{$column};
                        $keeper->{$column} = $duplicate->{$column};
                    }
                }

                if (! $keeper->is_active && $duplicate->is_active) {
                    $updates['is_active'] = true;
                    $keeper->is_active = true;
                }

                if ((int) $duplicate->sort_order < (int) $keeper->sort_order) {
                    $updates['sort_order'] = $duplicate->sort_order;
                    $keeper->sort_order = $duplicate->sort_order;
                }

                if ($updates) {
                    DB::table('contact_persons')->where('id', $keeper->id)->update($updates);
                }

                DB::table('contact_persons')->where('id', $duplicate->id)->delete();
            }

            // Normalise only after duplicates are gone so the unique index
            // (which may already exist from a previous partial run) is safe.
            if ($keeper->phone !== $phone) {
                DB::table('contact_persons')->where('id', $keeper->id)->update(['phone' => $phone]);
            }
        }

        if (! Schema::hasIndex('contact_persons', ['phone'])) {
            Schema::table('contact_persons', function (Blueprint $table) {
                $table->unique('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('contact_persons', ['phone'])) {
            Schema::table('contact_persons', function (Blueprint $table) {
                $table->dropUnique(['phone']);
            });
        }
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }
};
