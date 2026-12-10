<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Role as RoleModel;
use App\Models\User;
use App\Models\UserDataScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CommitteeContactSeeder extends Seeder
{
    /**
     * Public committee contacts. The public contact page reads from the
     * committee module, so each contact is a real (staff) user attached to the
     * active committee and flagged for public display. These are the
     * "Informasi Pendaftaran" contacts printed on the official PMB
     * 2027/2028 brochure; the brochure gives no committee positions for
     * them, so they are listed as members.
     *
     * @var array<int, array{name: string, position: string, phone: string}>
     */
    private const CONTACTS = [
        ['name' => 'Robby Bulu Manu', 'position' => 'anggota', 'phone' => '081236273625'],
        ['name' => 'Sius Bora', 'position' => 'anggota', 'phone' => '082341647080'],
        ['name' => 'Paulus Mikku Ate', 'position' => 'anggota', 'phone' => '089604143317'],
        ['name' => 'Maria Sulistiawati Bili Kali', 'position' => 'anggota', 'phone' => '081337169944'],
    ];

    public function run(): void
    {
        $year = AcademicYear::active() ?? AdmissionPeriod::current()?->academicYear;

        if (! $year) {
            $this->command?->warn('Tahun akademik belum tersedia. Kontak panitia tidak dibuat.');

            return;
        }

        $committee = Committee::firstOrCreate(
            [
                'academic_year_id' => $year->id,
                'name' => 'Panitia PMB ' . $year->name,
            ],
            [
                'description' => 'Kontak panitia yang tampil di halaman publik.',
                'is_active' => true,
            ],
        );

        if ($committee->isArchived()) {
            $this->command?->warn("Kepanitiaan {$committee->name} diarsipkan. Kontak publik tidak diubah.");

            return;
        }

        if (! $committee->is_active) {
            $committee->forceFill(['is_active' => true])->save();
        }

        foreach (self::CONTACTS as $contact) {
            $phone = $this->normalizePhone($contact['phone']);

            $user = User::query()
                ->where('nomor_hp', $phone)
                ->orWhere('email', $phone . '@panitia.unmaris.local')
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $contact['name'],
                    'email' => $phone . '@panitia.unmaris.local',
                    'nomor_hp' => $phone,
                    'password' => Hash::make(Str::random(32)),
                    'email_verified_at' => now(),
                ]);
            }

            $user->forceFill([
                'name' => $contact['name'],
                'nomor_hp' => $phone,
                'user_type' => UserType::Internal,
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $operator = RoleModel::query()->where('name', 'operator_pmb')->where('is_active', true)->first();
            if ($operator) {
                $user->syncRoles([$operator->name]);
            }

            $user->dataScopes()->updateOrCreate(
                ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
                ['granted_by' => $user->id],
            );

            $member = CommitteeMember::query()
                ->where('committee_id', $committee->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first()
                ?? new CommitteeMember([
                    'committee_id' => $committee->id,
                    'user_id' => $user->id,
                    'status' => 'active',
                    'joined_at' => now()->toDateString(),
                ]);

            $member->forceFill([
                'position' => $contact['position'],
                'is_public_contact' => true,
            ])->save();
        }

        $this->command?->info(
            'Kontak panitia publik siap: ' . count(self::CONTACTS) . ' orang pada ' . $committee->name . '.'
        );
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }
}
