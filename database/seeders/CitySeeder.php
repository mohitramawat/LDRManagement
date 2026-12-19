<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    /**
     * Seed the approved common City Master List idempotently.
     */
    public function run(): void
    {
        $suppliedLocations = [
            'PHALODI',
            'KOLOO PABUJI',
            'KUSHLAWA',
            'BHOJAKOR',
            'PEELWA',
            'GILAKOR(RAJASTHAN)',
            'NATHRAU(RAJASTHAN)',
            'BARNAU',
            'CHAMU',
            'CHERAI (RAJSTHAN)',
            'GHEWRA',
            'TIWARI',
            'BALRWA',
            'INDROKA',
            'NARWA',
            'JODHPUR',
            'DANGIYAWAS',
            'BHAWI',
            'BILARA',
            'JAITARAN',
            'BAR',
            'BEAWAR',
            'AJMER',
            'KISHANGARH',
            'DUDU(RAJASTHAN)',
            'BAGRU',
            'JAIPUR',
            'KAPARDA(RAJASTHAN)',
            'NIMAAJ',
            'PALWAL',
            'KHATAULI',
            'RISHIKESH',
            'MEERUT',
            'MUZAFFARNAGAR',
            'ROORKEE',
            'HARIDWAR',
            'DEHRADUN',
            'JAISALMER',
            'SAM(RAJASTHAN)',
            'BHILWARA',
            'CHITTOR (RJ)',
            'NIMBAHERA',
            'CHHOTI SADRI',
            'PRATAPGARH',
            'OSIYAN',
            'PALI',
            'SANDERAO',
            'SUMERPUR',
            'SHIVGANJ',
            'SIROHI',
            'MEHSANA (GUJARAT)',
            'AHMEDABAD',
        ];

        $existingKeys = [];
        foreach (DB::table('cities')->pluck('name') as $existingName) {
            $existingKeys[mb_strtolower(trim((string) $existingName))] = true;
        }

        $now = now();
        $rowsToInsert = [];
        $seenKeys = [];

        foreach ($suppliedLocations as $location) {
            $trimmed = trim($location);
            $normalizedKey = mb_strtolower($trimmed);

            if ($trimmed === '' || isset($seenKeys[$normalizedKey]) || isset($existingKeys[$normalizedKey])) {
                continue;
            }

            $seenKeys[$normalizedKey] = true;
            $rowsToInsert[] = [
                'name' => $trimmed,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rowsToInsert !== []) {
            DB::table('cities')->insert($rowsToInsert);
        }
    }
}
