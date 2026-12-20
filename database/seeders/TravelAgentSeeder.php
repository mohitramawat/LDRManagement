<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TravelAgentSeeder extends Seeder
{
    /**
     * Seed the supplied Travel Agent Master List idempotently.
     */
    public function run(): void
    {
        $existingKeys = [];
        foreach (DB::table('travel_agents')->pluck('name') as $existingName) {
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
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('travel_agents')->insert($rows);
        }
    }
}
