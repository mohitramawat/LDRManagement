<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SupplyItemSeeder::class,
            OfficeExpenseCategorySeeder::class,
            CitySeeder::class,
            TravelAgentSeeder::class,
            OtherOfficeSeeder::class,
        ]);
    }
}
