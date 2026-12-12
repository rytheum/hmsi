<?php

namespace Database\Seeders;

use App\Enums\MemberRole;
use App\Models\Division;
use App\Models\FundSource;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $activePeriod = Period::active() ?? Period::query()->firstOrCreate(
            ['name' => '2026/2027'],
            [
                'start_date' => '2026-09-01',
                'end_date' => '2027-08-31',
                'is_active' => true,
            ]
        );

        $divisionNames = [
            'Perlengkapan',
            'Humas',
            'Desain dan Dokumentasi',
            'Acara',
        ];

        $divisions = [];
        foreach ($divisionNames as $name) {
            $divisions[$name] = Division::query()->firstOrCreate([
                'period_id' => $activePeriod->id,
                'name' => $name,
            ]);
        }

        Setting::setForPeriod($activePeriod->id, 'kas_monthly_amount', Setting::getForPeriod($activePeriod->id, 'kas_monthly_amount', '15000'));
        Setting::setForPeriod($activePeriod->id, 'lpj_deadline_days', Setting::getForPeriod($activePeriod->id, 'lpj_deadline_days', '14'));
        Setting::setForPeriod(
            $activePeriod->id,
            'approval_order',
            Setting::getForPeriod($activePeriod->id, 'approval_order', 'Ketua HMSI, Ketua Pelaksana, BEM FTC, BPM FTC, Kaprodi, Dekan FTC, WR III')
        );

        foreach (FundSource::TYPES as $type => $label) {
            FundSource::query()->firstOrCreate([
                'name' => $label,
                'type' => $type,
            ]);
        }

        $roster = [
            // BPH
            [
                'nim' => '422024005',
                'name' => 'JOSEVAN',
                'angkatan' => 2024,
                'division' => null,
                'position' => 'Ketua HMSI',
                'role' => MemberRole::Ketua,
                'agreed_tata_tertib' => true,
            ],
            [
                'nim' => '422025003',
                'name' => 'Chendra Frendianata',
                'angkatan' => 2025,
                'division' => null,
                'position' => 'Wakil Ketua HMSI',
                'role' => MemberRole::Wakil,
                'agreed_tata_tertib' => true,
            ],
            [
                'nim' => '422024026',
                'name' => 'Nikeisha Yosephin P',
                'angkatan' => 2024,
                'division' => null,
                'position' => 'Bendahara HMSI',
                'role' => MemberRole::Bendahara,
                'agreed_tata_tertib' => true,
            ],

            // PERLENGKAPAN
            [
                'nim' => '422024017',
                'name' => 'Alvin Bungur',
                'angkatan' => 2024,
                'division' => 'Perlengkapan',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422025021',
                'name' => 'Valentino Saputra Wain',
                'angkatan' => 2025,
                'division' => 'Perlengkapan',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],

            // HUMAS
            [
                'nim' => '422025013',
                'name' => 'Daniella Patricia Wibisana',
                'angkatan' => 2025,
                'division' => 'Humas',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422025002',
                'name' => 'Efenni Yuliani Syah',
                'angkatan' => 2025,
                'division' => 'Humas',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422025022',
                'name' => 'Grant Jeconiah',
                'angkatan' => 2025,
                'division' => 'Humas',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],

            // DESAIN dan DOKUMENTASI
            [
                'nim' => '422025017',
                'name' => 'Federico Josephan',
                'angkatan' => 2025,
                'division' => 'Desain dan Dokumentasi',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422025008',
                'name' => 'Jay Melvin',
                'angkatan' => 2025,
                'division' => 'Desain dan Dokumentasi',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422024013',
                'name' => 'Aditya Sutanto',
                'angkatan' => 2024,
                'division' => 'Desain dan Dokumentasi',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],

            // ACARA
            [
                'nim' => '422024030',
                'name' => 'Vanessa Maria L. Pardede',
                'angkatan' => 2024,
                'division' => 'Acara',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422025023',
                'name' => 'Christopher Andrew',
                'angkatan' => 2025,
                'division' => 'Acara',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
            [
                'nim' => '422024007',
                'name' => 'Reuben Vincent C',
                'angkatan' => 2024,
                'division' => 'Acara',
                'position' => 'Anggota',
                'role' => MemberRole::Anggota,
            ],
        ];

        foreach ($roster as $item) {
            $member = Member::query()->updateOrCreate(
                ['nim' => $item['nim']],
                [
                    'name' => $item['name'],
                    'angkatan' => $item['angkatan'],
                    'agreed_tata_tertib' => $item['agreed_tata_tertib'] ?? false,
                    'password' => $item['nim'],
                ]
            );

            MemberPeriod::query()->updateOrCreate(
                ['member_id' => $member->id, 'period_id' => $activePeriod->id],
                [
                    'division_id' => $item['division'] ? $divisions[$item['division']]->id : null,
                    'position' => $item['position'],
                    'role' => $item['role'],
                    'status' => 'aktif',
                ]
            );
        }
    }
}
