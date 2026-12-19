<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupplyItemSeeder extends Seeder
{
    /**
     * Seed the approved daily bus supply catalog idempotently.
     */
    public function run(): void
    {
        $now = now();

        $items = [
            [
                'code' => 'bedsheet_set',
                'name' => 'Bedsheet Set',
                'default_rate' => '400.00',
                'daily_limit' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'water_bottle_kit',
                'name' => 'Water Bottle Kit',
                'default_rate' => '150.00',
                'daily_limit' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            if (! DB::table('supply_items')->where('code', $item['code'])->exists()) {
                DB::table('supply_items')->insert([
                    ...$item,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
