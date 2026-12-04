<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Natura del soggetto (colonna B del foglio ClientiFornitoriIstituzioni).
 *
 * Insert-only: i name sono etichette modificabili dalle Anagrafiche, il
 * seeder non deve mai sovrascrivere quello che l'interfaccia ha scritto.
 * I code invece sono la chiave stabile, e 'azienda' in particolare regge
 * il vincolo sulla dimensione (vedi OrganizationNature::COMPANY).
 */
class OrganizationNatureSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'azienda',               'name' => 'Azienda'],
            ['code' => 'ente',                  'name' => 'Ente'],
            ['code' => 'ets',                   'name' => 'ETS'],
            ['code' => 'libero_professionista', 'name' => 'Libero professionista'],
        ];

        foreach ($items as $index => $item) {
            DB::table('organization_natures')->insertOrIgnore([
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
