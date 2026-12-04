<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dimensione (colonna C). Classi della raccomandazione UE 2003/361,
 * compilate solo per le organizzazioni di natura Azienda.
 *
 * L'ordinamento non e estetico: micro < piccola < media < grande e la
 * sequenza con cui le classi vanno lette, e sort_order e il solo posto
 * dove questa informazione esiste.
 */
class OrganizationSizeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'micro',   'name' => 'Micro (0-9)'],
            ['code' => 'piccola', 'name' => 'Piccola (10-49)'],
            ['code' => 'media',   'name' => 'Media (50-249)'],
            ['code' => 'grande',  'name' => 'Grande (>250)'],
        ];

        foreach ($items as $index => $item) {
            DB::table('organization_sizes')->insertOrIgnore([
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => null,
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
