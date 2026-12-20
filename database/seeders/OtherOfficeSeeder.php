<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OtherOfficeSeeder extends Seeder
{
    /**
     * Seed the supplied Other Office Master List idempotently.
     */
    public function run(): void
    {
        $existingKeys = [];
        foreach (DB::table('other_offices')->pluck('office_name') as $existingName) {
            $normalized = preg_replace('/\s+/u', ' ', trim((string) $existingName)) ?? trim((string) $existingName);
            $existingKeys[mb_strtolower($normalized)] = true;
        }

        $now = now();
        $rows = [];

        foreach (PartnerOfficeCatalog::names() as $name) {
            $key = mb_strtolower($name);
            if (isset($existingKeys[$key])) {
                continue;
            }

            $existingKeys[$key] = true;
            $rows[] = [
                'office_name' => $name,
                'is_settled' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('other_offices')->insert($rows);
        }
    }
}
