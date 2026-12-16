<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LeadStatusSeeder extends Seeder
{
    public function run(): void
    {
        // Quattro stati, come nel prototipo approvato dal cliente.
        $items = [
            ['code' => 'new',       'name' => 'Da contattare',  'is_won' => false, 'is_lost' => false],
            ['code' => 'contacted', 'name' => 'In lavorazione', 'is_won' => false, 'is_lost' => false],
            ['code' => 'converted', 'name' => 'Convertito',     'is_won' => true,  'is_lost' => false],
            ['code' => 'lost',      'name' => 'Perso',          'is_won' => false, 'is_lost' => true],
        ];

        foreach ($items as $index => $item) {
            DB::table('lead_statuses')->insertOrIgnore([
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => null,
                'is_won' => $item['is_won'],
                'is_lost' => $item['is_lost'],
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
