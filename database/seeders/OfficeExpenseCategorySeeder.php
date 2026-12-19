<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfficeExpenseCategorySeeder extends Seeder
{
    /**
     * Seed the 8 approved office expense categories idempotently.
     */
    public function run(): void
    {
        $now = now();

        $categories = [
            ['slug' => 'office_rent', 'name' => 'Office Rent'],
            ['slug' => 'electricity', 'name' => 'Electricity'],
            ['slug' => 'tea_pantry', 'name' => 'Tea / Pantry'],
            ['slug' => 'internet_phone', 'name' => 'Internet / Phone'],
            ['slug' => 'stationery', 'name' => 'Stationery'],
            ['slug' => 'inventory', 'name' => 'Inventory'],
            ['slug' => 'cleaning_materials', 'name' => 'Cleaning Materials'],
            ['slug' => 'other_office_expenses', 'name' => 'Other Office Expenses'],
        ];

        foreach ($categories as $category) {
            if (! DB::table('office_expense_categories')->where('slug', $category['slug'])->exists()) {
                DB::table('office_expense_categories')->insert([
                    'slug' => $category['slug'],
                    'name' => $category['name'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
